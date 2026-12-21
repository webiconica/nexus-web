<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\StripeBillingService;
use App\Services\TenantContext;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        $rawPlan = strtolower((string) $request->query('plan', 'monthly'));
        $plan    = in_array($rawPlan, ['annual', 'anual'], true) ? 'annual' : 'monthly';

        return view('auth.register', compact('plan'));
    }

    public function store(Request $request, StripeBillingService $billing): RedirectResponse
    {
        $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:150'],
            'email'        => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password'     => ['required', 'confirmed', Rules\Password::defaults()],
            'plan'         => ['nullable', 'string', 'in:monthly,annual,mensual,anual'],
        ], [
            'company_name.required' => 'Por favor ingresa el nombre de tu empresa o proyecto.',
        ]);

        // Validación opcional de Cloudflare Turnstile si está configurado en .env
        $this->verifyTurnstile($request);

        $rawPlan = strtolower((string) $request->input('plan', 'monthly'));
        $plan    = in_array($rawPlan, ['annual', 'anual'], true) ? 'annual' : 'monthly';

        [$user, $tenant] = DB::transaction(function () use ($request, $plan) {
            $baseSlug = Str::slug($request->company_name) ?: 'empresa';
            $slug     = $baseSlug . '-' . strtolower(Str::random(4));

            // 1. Crear el Tenant aislado pendiente de Checkout (se activa tras ingresar tarjeta en Stripe)
            $tenant = Tenant::create([
                'name'                    => trim($request->company_name),
                'slug'                    => $slug,
                'plan'                    => 'starter',
                'billing_cycle'           => $plan,
                'subscription_status'     => 'pending_checkout',
                'monthly_chat_limit'      => 500,
                'crm_only_mode'           => false,
                'is_active'               => false,
                'ai_unlimited'            => false,
                'ai_trial_used'           => false,
                'ai_included_balance_mxn' => 0,
                'ai_topup_balance_mxn'    => 0,
            ]);

            // Fijar el contexto del nuevo Tenant para que BelongsToTenant asigne su ID
            TenantContext::set($tenant);

            // 2. Configuraciones iniciales de marca y chatbot para este Tenant
            $initialSettings = [
                'site_name'       => $tenant->name,
                'contact_email'   => strtolower(trim($request->email)),
                'chatbot_name'    => 'Asistente ' . $tenant->name,
                'chatbot_welcome' => '¡Hola! 👋 Bienvenido a ' . $tenant->name . '. ¿En qué te podemos ayudar hoy?',
                'chatbot_context' => "Eres el asistente comercial de {$tenant->name}. Responde con amabilidad, resuelve dudas y solicita nombre y WhatsApp para cotizar o agendar.",
                'brand_dark'      => '#1A0B5E',
                'brand_light'     => '#6366F1',
            ];

            foreach ($initialSettings as $key => $value) {
                Setting::updateOrCreate(
                    ['tenant_id' => $tenant->id, 'key' => $key],
                    ['value' => $value]
                );
            }

            // 3. Crear el usuario vinculado al Tenant
            $user = User::create([
                'tenant_id' => $tenant->id,
                'name'      => trim($request->name),
                'email'     => strtolower(trim($request->email)),
                'password'  => Hash::make($request->password),
            ]);

            $adminRole = Role::firstOrCreate(['name' => 'Admin']);
            $user->assignRole($adminRole);

            return [$user, $tenant];
        });

        event(new Registered($user));

        Auth::login($user);

        // 4. Redirigir a Stripe Checkout (30 días gratis, $0.00 hoy) para activar el tenant y abonar $10 MXN de IA
        try {
            $session = $billing->createSubscriptionCheckout(
                $tenant,
                $plan,
                $user->email,
                route('admin.billing.index') . '?checkout=success&session_id={CHECKOUT_SESSION_ID}',
                route('admin.billing.index', ['checkout' => 'canceled'])
            );

            return redirect()->away($session->url);
        } catch (\Throwable $e) {
            Log::error("Error creando Checkout tras registro (Tenant {$tenant->id}): " . $e->getMessage());

            return redirect()
                ->route('admin.billing.index')
                ->with('error', 'Tu cuenta fue creada, pero no pudimos abrir la pasarela de pago. Selecciona tu plan para activar tus 30 días gratis.');
        }
    }

    protected function verifyTurnstile(Request $request): void
    {
        $secretKey = env('TURNSTILE_SECRET_KEY');
        if (empty($secretKey)) {
            return;
        }

        $token = $request->input('cf-turnstile-response');
        if (empty($token)) {
            throw ValidationException::withMessages([
                'email' => 'Por favor completa la verificación de seguridad antes de continuar.',
            ]);
        }

        $response = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret'   => $secretKey,
            'response' => $token,
            'remoteip' => $request->ip(),
        ]);

        if (!$response->json('success')) {
            throw ValidationException::withMessages([
                'email' => 'La verificación de seguridad expiró o falló. Intenta de nuevo.',
            ]);
        }
    }
}