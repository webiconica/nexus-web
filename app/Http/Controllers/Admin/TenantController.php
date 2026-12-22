<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiUsageLog;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantProvisioner;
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

        return view('admin.tenants.index', compact(
            'tenants',
            'platformUsageByTenant',
            'tenantsWithOwnKey',
            'clientUsers',
            'ownersByTenant'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->filled('custom_domain')) {
            $request->merge([
                'custom_domain' => $this->normalizeDomain($request->input('custom_domain')),
            ]);
        }

        $validated = $request->validate([
            'name'                => 'required|string|max:150',
            'custom_domain'       => 'nullable|string|max:150|unique:tenants,custom_domain',
            'plan'                => 'required|in:emprendedor,negocio,pro',
            'monthly_chat_limit'  => 'required|integer|min:100|max:100000',
            'ai_credit_limit_mxn' => 'nullable|numeric|min:0|max:999999.99',
            'ai_allow_byok'       => 'nullable|boolean',
            'admin_name'          => 'required|string|max:120',
            'admin_email'         => 'required|email|unique:users,email',
            'admin_password'      => 'required|string|min:8',
        ], [
            'custom_domain.unique' => 'Ese dominio ya está asignado a otro cliente en la plataforma.',
        ]);

        $aiCreditLimit = isset($validated['ai_credit_limit_mxn']) && $validated['ai_credit_limit_mxn'] !== ''
            ? round((float) $validated['ai_credit_limit_mxn'], 2)
            : null;

        $tenant = DB::transaction(function () use ($validated, $request, $aiCreditLimit) {
            $tenant = Tenant::create([
                'name'                => trim($validated['name']),
                'slug'                => Str::slug($validated['name']) . '-' . Str::lower(Str::random(4)),
                'custom_domain'       => !empty($validated['custom_domain']) ? $validated['custom_domain'] : null,
                'allowed_origins'     => ['*'],
                'plan'                => $validated['plan'],
                'monthly_chat_limit'  => $validated['monthly_chat_limit'],
                'ai_credit_limit_mxn' => $aiCreditLimit,
                'ai_allow_byok'       => $request->boolean('ai_allow_byok'),
                'crm_only_mode'       => $request->boolean('crm_only_mode'),
                'is_active'           => true,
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

        return back()->with('success', "Cliente «{$tenant->name}» creado y aprovisionado con API Key: {$tenant->api_key}");
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        if ($request->filled('custom_domain')) {
            $request->merge([
                'custom_domain' => $this->normalizeDomain($request->input('custom_domain')),
            ]);
        }

        $validated = $request->validate([
            'name'                => 'required|string|max:150',
            'custom_domain'       => [
                'nullable',
                'string',
                'max:150',
                Rule::unique('tenants', 'custom_domain')->ignore($tenant->id),
            ],
            'plan'                => 'required|in:emprendedor,negocio,pro',
            'monthly_chat_limit'  => 'required|integer|min:100|max:100000',
            'ai_credit_limit_mxn' => 'nullable|numeric|min:0|max:999999.99',
            'ai_allow_byok'       => 'nullable|boolean',
        ], [
            'custom_domain.unique' => 'Ese dominio ya está asignado a otro cliente en la plataforma.',
        ]);

        $wasCrmOnly = (bool) $tenant->crm_only_mode;
        $nowCrmOnly = $tenant->id === 1 ? false : $request->boolean('crm_only_mode');

        $aiCreditLimit = isset($validated['ai_credit_limit_mxn']) && $validated['ai_credit_limit_mxn'] !== ''
            ? round((float) $validated['ai_credit_limit_mxn'], 2)
            : null;

        $tenant->update([
            'name'                => trim($validated['name']),
            'custom_domain'       => !empty($validated['custom_domain']) ? $validated['custom_domain'] : null,
            'plan'                => $validated['plan'],
            'monthly_chat_limit'  => $validated['monthly_chat_limit'],
            'ai_credit_limit_mxn' => $aiCreditLimit,
            'ai_allow_byok'       => $request->boolean('ai_allow_byok'),
            'crm_only_mode'       => $nowCrmOnly,
        ]);

        // Si se le activó el sitio web por primera vez, asegurar página inicio y menú base
        if ($wasCrmOnly && !$nowCrmOnly) {
            $contactEmail = User::where('tenant_id', $tenant->id)->value('email') ?? 'contacto@ejemplo.com';
            TenantProvisioner::provision($tenant, $contactEmail);
        }

        return back()->with('success', "Datos, dominio y configuración de IA de «{$tenant->name}» actualizados.");
    }

    public function topupAiCredit(Request $request, Tenant $tenant, \App\Services\AiWalletService $wallet): RedirectResponse
    {
        $validated = $request->validate([
            'amount_mxn' => 'required|numeric|min:1|max:500000',
        ]);

        if ($tenant->ai_unlimited) {
            return back()->with('error', "«{$tenant->name}» tiene saldo ilimitado; no requiere recargas.");
        }

        $amount = round((float) $validated['amount_mxn'], 2);
        $wallet->creditTopup(
            $tenant,
            $amount,
            null,
            \App\Models\AiWalletTransaction::TYPE_MANUAL_ADJUSTMENT,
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
     * Ceder un sitio (tenant) creado por Super Admin a la cuenta de un cliente.
     */
    /**
     * Ceder un sitio (tenant) creado por Super Admin a la cuenta de un cliente.
     */
    public function handover(Request $request, Tenant $tenant): RedirectResponse
    {
        if ($tenant->id === 1) {
            return back()->with('error', 'No se puede ceder el sitio principal (#1) de la plataforma. Duplícalo primero hacia un nuevo tenant y cede la copia.');
        }

        $validated = $request->validate([
            'client_email'    => 'required|email|max:150',
            'client_name'     => 'nullable|string|max:120',
            'client_password' => 'nullable|string|min:8',
            'set_as_primary'  => 'nullable|boolean',
        ]);

        $email = strtolower(trim($validated['client_email']));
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

    
}