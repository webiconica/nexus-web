<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\AiWalletTransaction;
use App\Models\Page;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\TenantManualPayment;
use App\Models\User;
use App\Services\AiWalletService;
use App\Services\BillingConfigService;
use App\Services\TenantProvisioner;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class TenantController extends Controller
{
    public function index(): View
    {
        $tenants = Tenant::orderBy('id')->get();

        // Consumo acumulado con llave maestra de plataforma agrupado por tenant
        $platformUsageByTenant = AiUsageLog::withoutGlobalScope('tenant')
            ->where('key_source', 'platform')
            ->selectRaw('tenant_id, COALESCE(SUM(cost_mxn), 0) as spent_mxn, COALESCE(SUM(total_tokens), 0) as total_tokens, COUNT(*) as total_requests')
            ->groupBy('tenant_id')
            ->get()
            ->keyBy('tenant_id');

        // Identificar qué tenants tienen una API Key propia (BYOK) guardada en settings
        $tenantsWithOwnKey = Setting::withoutGlobalScope('tenant')
            ->where('key', 'gemini_api_key')
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->pluck('tenant_id')
            ->flip()
            ->all();

        // Usuarios existentes (excluyendo Super Admins) para el selector del modal "Ceder sitio"
        $clientUsers = User::whereDoesntHave('roles', fn ($q) => $q->where('name', 'Super Admin'))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'max_sites']);

        // Dueños actuales vinculados por tenant desde la tabla pivote tenant_user
        $ownersByTenant = DB::table('tenant_user')
            ->join('users', 'users.id', '=', 'tenant_user.user_id')
            ->select('tenant_user.tenant_id', 'users.id', 'users.name', 'users.email', 'tenant_user.role')
            ->get()
            ->groupBy('tenant_id');

        $billingSettings = BillingConfigService::settings();
        $plans           = BillingConfigService::plans();

        return view('admin.tenants.index', compact(
            'tenants',
            'platformUsageByTenant',
            'tenantsWithOwnKey',
            'clientUsers',
            'ownersByTenant',
            'billingSettings',
            'plans'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('custom_domain')) {
            $request->merge([
                'custom_domain' => $this->normalizeDomain($request->input('custom_domain')),
            ]);
        }

        $validPlanCodes = array_keys(BillingConfigService::plans());

        $validated = $request->validate([
            'name'                => ['required', 'string', 'max:150'],
            'custom_domain'       => ['nullable', 'string', 'max:150', Rule::unique('tenants', 'custom_domain')],
            'plan_code'           => ['required', 'string', Rule::in($validPlanCodes)],
            'billing_mode'        => ['required', 'string', Rule::in(['manual', 'stripe'])],
            'monthly_chat_limit'  => ['required', 'integer', 'min:100', 'max:100000'],
            'ai_credit_limit_mxn' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'ai_allow_byok'       => ['nullable', 'boolean'],
            'admin_name'          => ['required', 'string', 'max:120'],
            'admin_email'         => ['required', 'email', Rule::unique('users', 'email')],
            'admin_password'      => ['required', 'string', 'min:8'],
        ], [
            'custom_domain.unique' => 'Ese dominio ya está asignado a otro cliente en la plataforma.',
        ]);

        $planCode      = $validated['plan_code'];
        $plan          = BillingConfigService::plan($planCode);
        $cycle         = (string) ($plan['billing_cycle'] ?? 'monthly');
        $billingMode   = $validated['billing_mode'];
        $includesAi    = !empty($plan['includes_ai']);
        $aiCreditLimit = isset($validated['ai_credit_limit_mxn']) && $validated['ai_credit_limit_mxn'] !== ''
            ? round((float) $validated['ai_credit_limit_mxn'], 2)
            : null;

        $isManual        = $billingMode === 'manual';
        $initialIncluded = ($isManual && $includesAi) ? (float) ($plan['monthly_ai_grant_mxn'] ?? 0) : 0.0;

        $tenant = DB::transaction(function () use (
            $validated,
            $request,
            $planCode,
            $cycle,
            $billingMode,
            $isManual,
            $includesAi,
            $aiCreditLimit,
            $initialIncluded
        ) {
            $tenant = Tenant::create([
                'name'                    => trim($validated['name']),
                'slug'                    => Str::slug($validated['name']) . '-' . Str::lower(Str::random(4)),
                'custom_domain'           => !empty($validated['custom_domain']) ? $validated['custom_domain'] : null,
                'allowed_origins'         => ['*'],
                'plan'                    => $this->mapLegacyPlan($planCode),
                'plan_code'               => $planCode,
                'billing_cycle'           => $cycle,
                'billing_mode'            => $billingMode,
                'subscription_status'     => $isManual ? 'active' : 'pending_checkout',
                'subscription_ends_at'    => $isManual ? ($cycle === 'annual' ? now()->addYear() : now()->addMonth()) : null,
                'monthly_chat_limit'      => $validated['monthly_chat_limit'],
                'ai_credit_limit_mxn'     => $aiCreditLimit,
                'ai_unlimited'            => $aiCreditLimit === null,
                'ai_included_balance_mxn' => $initialIncluded,
                'ai_topup_balance_mxn'    => 0,
                'ai_cycle_renews_at'      => ($isManual && $includesAi) ? now()->addMonth() : null,
                'ai_allow_byok'           => $request->boolean('ai_allow_byok'),
                'crm_only_mode'           => $request->boolean('crm_only_mode'),
                'is_active'               => true,
            ]);

            $adminUser = User::create([
                'tenant_id' => $tenant->id,
                'name'      => trim($validated['admin_name']),
                'email'     => strtolower(trim($validated['admin_email'])),
                'password'  => Hash::make($validated['admin_password']),
            ]);

            $adminRole = Role::firstOrCreate(['name' => 'Admin']);
            $adminUser->assignRole($adminRole);

            $adminUser->tenants()->syncWithoutDetaching([
                $tenant->id => ['role' => 'owner'],
            ]);

            TenantProvisioner::provision($tenant, $adminUser->email);

            return $tenant;
        });

        return back()->with(
            'success',
            "Cliente «{$tenant->name}» creado ({$plan['name']} · {$billingMode}) y aprovisionado con API Key: {$tenant->api_key}"
        );
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        if ($request->filled('custom_domain')) {
            $request->merge([
                'custom_domain' => $this->normalizeDomain($request->input('custom_domain')),
            ]);
        }

        $validPlanCodes = array_keys(BillingConfigService::plans());

        $validated = $request->validate([
            'name'                => ['required', 'string', 'max:150'],
            'custom_domain'       => [
                'nullable',
                'string',
                'max:150',
                Rule::unique('tenants', 'custom_domain')->ignore($tenant->id),
            ],
            'plan_code'           => $tenant->id === 1
                ? ['nullable', 'string']
                : ['required', 'string', Rule::in($validPlanCodes)],
            'monthly_chat_limit'  => ['required', 'integer', 'min:100', 'max:100000'],
            'ai_credit_limit_mxn' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'ai_allow_byok'       => ['nullable', 'boolean'],
        ], [
            'custom_domain.unique' => 'Ese dominio ya está asignado a otro cliente en la plataforma.',
        ]);

        $wasCrmOnly = (bool) $tenant->crm_only_mode;
        $nowCrmOnly = $tenant->id === 1 ? false : $request->boolean('crm_only_mode');

        $aiCreditLimit = isset($validated['ai_credit_limit_mxn']) && $validated['ai_credit_limit_mxn'] !== ''
            ? round((float) $validated['ai_credit_limit_mxn'], 2)
            : null;

        $updates = [
            'name'                => trim($validated['name']),
            'custom_domain'       => !empty($validated['custom_domain']) ? $validated['custom_domain'] : null,
            'monthly_chat_limit'  => $validated['monthly_chat_limit'],
            'ai_credit_limit_mxn' => $aiCreditLimit,
            'ai_unlimited'        => $tenant->id === 1 ? true : ($aiCreditLimit === null),
            'ai_allow_byok'       => $request->boolean('ai_allow_byok'),
            'crm_only_mode'       => $nowCrmOnly,
        ];

        if ($tenant->id !== 1 && !empty($validated['plan_code'])) {
            $planCode = $validated['plan_code'];
            $plan     = BillingConfigService::plan($planCode);

            $updates['plan_code']     = $planCode;
            $updates['plan']          = $this->mapLegacyPlan($planCode);
            $updates['billing_cycle'] = (string) ($plan['billing_cycle'] ?? $tenant->billing_cycle);

            if (empty($plan['includes_ai'])) {
                $updates['ai_included_balance_mxn'] = 0;
                $updates['ai_cycle_renews_at']      = null;
            }
        }

        $tenant->update($updates);

        // Si se le activó el sitio web por primera vez, asegurar página inicio y menú base
        if ($wasCrmOnly && !$nowCrmOnly) {
            $contactEmail = User::where('tenant_id', $tenant->id)->value('email') ?? 'contacto@ejemplo.com';
            TenantProvisioner::provision($tenant, $contactEmail);
        }

        AiWalletService::forgetStatusCache($tenant->id);

        return back()->with('success', "Datos, dominio y configuración de IA de «{$tenant->name}» actualizados.");
    }

    public function topupAiCredit(Request $request, Tenant $tenant, AiWalletService $wallet): RedirectResponse
    {
        $validated = $request->validate([
            'amount_mxn' => ['required', 'numeric', 'min:1', 'max:500000'],
        ]);

        if ($tenant->ai_unlimited) {
            return back()->with('error', "«{$tenant->name}» tiene saldo ilimitado; no requiere recargas.");
        }

        $amount = round((float) $validated['amount_mxn'], 2);

        $wallet->creditTopup(
            $tenant,
            $amount,
            null,
            AiWalletTransaction::TYPE_MANUAL_ADJUSTMENT,
            'Recarga manual desde Super Admin'
        );

        return back()->with(
            'success',
            "Se acreditaron $" . number_format($amount, 2) . " MXN en bolsas a «{$tenant->name}». Saldo total actual: $" . number_format($tenant->aiTotalBalanceMxn(), 2) . " MXN."
        );
    }

    public function resetAiUsage(Tenant $tenant): RedirectResponse
    {
        AiUsageLog::withoutGlobalScope('tenant')
            ->where('tenant_id', $tenant->id)
            ->where('key_source', 'platform')
            ->delete();

        AiWalletService::forgetStatusCache($tenant->id);

        return back()->with('success', "Consumo de IA en plataforma de «{$tenant->name}» reiniciado a $0.00 MXN.");
    }

    public function toggleStatus(Tenant $tenant): RedirectResponse
    {
        if ($tenant->id === 1) {
            return back()->with('error', 'No se puede suspender el Tenant principal.');
        }

        $tenant->update(['is_active' => !$tenant->is_active]);

        return back()->with('success', 'Estado del cliente actualizado.');
    }

    /**
     * Ceder un sitio (tenant) creado por Super Admin a la cuenta de un cliente.
     */
    public function handover(Request $request, Tenant $tenant): RedirectResponse
    {
        if ($tenant->id === 1) {
            return back()->with('error', 'No se puede ceder el sitio principal (#1) de la plataforma. Duplícalo primero hacia un nuevo tenant y cede la copia.');
        }

        $validated = $request->validate([
            'client_email'    => ['required', 'email', 'max:150'],
            'client_name'     => ['nullable', 'string', 'max:120'],
            'client_password' => ['nullable', 'string', 'min:8'],
            'set_as_primary'  => ['nullable', 'boolean'],
        ]);

        $email        = strtolower(trim($validated['client_email']));
        $existingUser = User::where('email', $email)->first();

        if (!$existingUser && empty($validated['client_password'])) {
            return back()->with('error', "El correo {$email} aún no tiene cuenta. Selecciona «Crear cuenta nueva» e ingresa una contraseña.");
        }

        $clientUser = DB::transaction(function () use ($tenant, $validated, $email, $existingUser, $request) {
            $user = $existingUser;

            // Si el cliente aún no existe, lo creamos con rol Admin
            if (!$user) {
                $user = User::create([
                    'tenant_id' => $tenant->id,
                    'name'      => trim((string) ($validated['client_name'] ?? '')) ?: explode('@', $email)[0],
                    'email'     => $email,
                    'password'  => Hash::make($validated['client_password']),
                    'max_sites' => 1,
                ]);

                $adminRole = Role::firstOrCreate(['name' => 'Admin']);
                $user->assignRole($adminRole);
            } else {
                // Asegurar que pueda acceder al panel si se le cede el sitio
                if (!$user->hasAnyRole(['Super Admin', 'Admin'])) {
                    $adminRole = Role::firstOrCreate(['name' => 'Admin']);
                    $user->assignRole($adminRole);
                }

                // Evitar sobrescribir el sitio principal de un Super Admin por accidente
                if (!$user->hasRole('Super Admin') && ($request->boolean('set_as_primary', false) || empty($user->tenant_id))) {
                    $user->update(['tenant_id' => $tenant->id]);
                }
            }

            // Vincular el sitio al cliente en tenant_user como owner
            $user->tenants()->syncWithoutDetaching([
                $tenant->id => ['role' => 'owner'],
            ]);

            return $user;
        });

        return back()->with(
            'success',
            "Sitio «{$tenant->name}» cedido correctamente a {$clientUser->email}. Ya puede verlo desde su cuenta."
        );
    }

    /**
     * Guarda interruptores globales y por plan (Stripe ON/OFF y Manual ON/OFF).
     */
    public function updateBillingSettings(Request $request): RedirectResponse
    {
        $stripeGlobal = $request->boolean('stripe_enabled');
        $manualGlobal = $request->boolean('manual_enabled');
        $inputPlans   = (array) $request->input('plan_methods', []);

        $planMethods = [];
        foreach (array_keys(BillingConfigService::plans()) as $code) {
            $planMethods[$code] = [
                'stripe' => !empty($inputPlans[$code]['stripe']),
                'manual' => !empty($inputPlans[$code]['manual']),
            ];
        }

        BillingConfigService::saveSettings($stripeGlobal, $manualGlobal, $planMethods);

        return back()->with('success', 'Configuración de métodos de cobro actualizada correctamente.');
    }

    /**
     * Cambia el plan, modalidad de cobro y overrides (heredar / forzar ON / forzar OFF) de un tenant.
     */
    public function updateTenantBilling(Request $request, Tenant $tenant): RedirectResponse
    {
        if ($tenant->id === 1) {
            return back()->with('error', 'La cuenta interna principal no requiere cambios de facturación.');
        }

        $validPlanCodes = array_keys(BillingConfigService::plans());

        $validated = $request->validate([
            'plan_code'            => ['required', 'string', Rule::in($validPlanCodes)],
            'billing_mode'         => ['required', 'string', Rule::in(['stripe', 'manual'])],
            'allow_stripe_billing' => ['nullable', Rule::in(['inherit', '1', '0'])],
            'allow_manual_billing' => ['nullable', Rule::in(['inherit', '1', '0'])],
            'manual_billing_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $planCode = $validated['plan_code'];
        $plan     = BillingConfigService::plan($planCode);

        $parseTriState = static function (?string $val): ?bool {
            return match ($val) {
                '1'     => true,
                '0'     => false,
                default => null,
            };
        };

        $updates = [
            'plan'                 => $this->mapLegacyPlan($planCode),
            'plan_code'            => $planCode,
            // Los planes sin IA ($649 y $999) se fuerzan automáticamente a 'annual' desde config/plans.php
            'billing_cycle'        => (string) ($plan['billing_cycle'] ?? 'monthly'),
            'billing_mode'         => $validated['billing_mode'],
            'allow_stripe_billing' => $parseTriState($validated['allow_stripe_billing'] ?? 'inherit'),
            'allow_manual_billing' => $parseTriState($validated['allow_manual_billing'] ?? 'inherit'),
            'manual_billing_notes' => $validated['manual_billing_notes'] ?? null,
        ];

        if (empty($plan['includes_ai'])) {
            $updates['ai_included_balance_mxn'] = 0;
            $updates['ai_cycle_renews_at']      = null;
        }

        $tenant->update($updates);

        AiWalletService::forgetStatusCache($tenant->id);

        return back()->with('success', "Facturación de «{$tenant->name}» actualizada ({$plan['name']} · {$validated['billing_mode']}).");
    }

    /**
     * Registra un pago manual (SPEI, depósito, efectivo), extiende +1 mes o +1 año y activa la cuenta.
     */
    public function recordManualPayment(Request $request, Tenant $tenant, AiWalletService $wallet): RedirectResponse
    {
        if ($tenant->id === 1) {
            return back()->with('error', 'La cuenta interna principal no requiere pagos manuales.');
        }

        $validPlanCodes = array_keys(BillingConfigService::plans());

        $validated = $request->validate([
            'plan_code'      => ['required', 'string', Rule::in($validPlanCodes)],
            'amount_mxn'     => ['nullable', 'numeric', 'min:0', 'max:500000'],
            'payment_method' => ['required', 'string', Rule::in(['spei', 'transferencia', 'efectivo', 'deposito', 'otro'])],
            'reference'      => ['nullable', 'string', 'max:120'],
            'notes'          => ['nullable', 'string', 'max:500'],
            'paid_at'        => ['nullable', 'date'],
        ]);

        $planCode = $validated['plan_code'];
        $plan     = BillingConfigService::plan($planCode);

        if (!$tenant->canUseManualBilling($planCode)) {
            return back()->with('error', "El cobro manual está desactivado para {$plan['name']} en esta cuenta.");
        }

        // Ciclo dictado estrictamente por el plan ($649 y $999 siempre serán 'annual')
        $cycle  = (string) $plan['billing_cycle'];
        $amount = isset($validated['amount_mxn']) && $validated['amount_mxn'] !== ''
            ? round((float) $validated['amount_mxn'], 2)
            : (float) $plan['price_mxn'];

        $paidAt = !empty($validated['paid_at']) ? Carbon::parse($validated['paid_at']) : now();

        // Si ya tiene vigencia futura activa, extender desde esa fecha para no robarle días
        $periodStart = ($tenant->subscription_ends_at && $tenant->subscription_ends_at->isFuture())
            ? $tenant->subscription_ends_at->copy()
            : $paidAt->copy();

        $periodEnd = $cycle === 'annual'
            ? $periodStart->copy()->addYear()
            : $periodStart->copy()->addMonth();

        $payment = DB::transaction(function () use ($tenant, $request, $planCode, $plan, $cycle, $amount, $validated, $paidAt, $periodStart, $periodEnd) {
            $record = TenantManualPayment::create([
                'tenant_id'        => $tenant->id,
                'recorded_by'      => $request->user()?->id,
                'plan_code'        => $planCode,
                'billing_cycle'    => $cycle,
                'amount_mxn'       => $amount,
                'payment_method'   => $validated['payment_method'],
                'reference'        => $validated['reference'] ?? null,
                'period_starts_at' => $periodStart,
                'period_ends_at'   => $periodEnd,
                'notes'            => $validated['notes'] ?? null,
                'paid_at'          => $paidAt,
            ]);

            $updates = [
                'plan'                   => $this->mapLegacyPlan($planCode),
                'plan_code'              => $planCode,
                'billing_cycle'          => $cycle,
                'billing_mode'           => 'manual',
                'subscription_status'    => 'active',
                'subscription_ends_at'   => $periodEnd,
                'last_manual_payment_at' => $paidAt,
                'is_active'              => true,
            ];

            if (empty($plan['includes_ai'])) {
                $updates['ai_included_balance_mxn'] = 0;
                $updates['ai_cycle_renews_at']      = null;
            }

            $tenant->update($updates);

            return $record;
        });

        // Aprovisionar portada inicial si es un cliente nuevo registrado manualmente
        $hasPages = Page::withoutGlobalScope('tenant')->where('tenant_id', $tenant->id)->exists();
        if (!$hasPages) {
            $ownerEmail = (string) User::where('tenant_id', $tenant->id)->value('email');
            TenantProvisioner::provision($tenant, $ownerEmail ?: 'contacto@webiconica.com');
        }

        // Si es plan con IA ($350/mes o $3,500/año), abonar saldo mensual y bono anual si aplica
        $monthlyGrant = (float) ($plan['monthly_ai_grant_mxn'] ?? 0);
        if (!empty($plan['includes_ai']) && $monthlyGrant > 0) {
            $wallet->resetMonthlyIncluded(
                $tenant,
                $monthlyGrant,
                'manual_pay_' . $payment->id,
                "Pago manual #{$payment->id} — {$plan['name']}"
            );
        }

        $annualBonus = (float) ($plan['annual_ai_bonus_mxn'] ?? 0);
        if (!empty($plan['includes_ai']) && $annualBonus > 0 && !$tenant->annual_bonus_granted) {
            $wallet->creditTopup(
                $tenant,
                $annualBonus,
                'manual_annual_bonus_' . $payment->id,
                AiWalletTransaction::TYPE_BONUS,
                "Bono de bienvenida {$plan['name']} (Pago manual #{$payment->id})"
            );
            $tenant->update(['annual_bonus_granted' => true]);
        }

        AiWalletService::forgetStatusCache($tenant->id);

        return back()->with(
            'success',
            "Pago manual de $" . number_format($amount, 2) . " MXN registrado para «{$tenant->name}» ({$plan['name']}). Vigente hasta {$periodEnd->format('d/m/Y')}."
        );
    }

    protected function normalizeDomain(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $clean = strtolower(trim($raw));
        $clean = preg_replace('#^https?://#', '', $clean);
        $clean = preg_replace('#^www\.#', '', $clean);
        $clean = explode('/', $clean)[0];

        return $clean !== '' ? $clean : null;
    }

    /**
     * Mantiene poblada la columna legacy `plan` para compatibilidad con vistas o consultas antiguas.
     */
    protected function mapLegacyPlan(string $planCode): string
    {
        return match ($planCode) {
            'presencia_anual' => 'emprendedor',
            'comercial_anual', 'ia_mensual' => 'negocio',
            default => 'pro',
        };
    }
}