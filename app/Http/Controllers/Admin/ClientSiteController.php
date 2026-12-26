<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AiWalletService;
use App\Services\BillingConfigService;
use App\Services\CwpDomainService;
use App\Services\TenantCloner;
use App\Services\TenantContext;
use App\Services\TenantProvisioner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class ClientSiteController extends Controller
{
    public function index(Request $request, CwpDomainService $cwp): View
    {
        $user          = $request->user();
        $isSuperAdmin  = $this->isSuperAdmin($user);
        $sites         = $user->accessibleTenants();
        $currentTenant = TenantContext::current();

        $draftCount          = method_exists($user, 'draftSitesCount') ? $user->draftSitesCount() : 0;
        $publishedCount      = method_exists($user, 'publishedSitesCount') ? $user->publishedSitesCount() : 0;
        $maxDraftSites       = defined(User::class . '::MAX_DRAFT_SITES') ? User::MAX_DRAFT_SITES : 2;
        $remainingDraftSlots = method_exists($user, 'remainingDraftSlots')
            ? $user->remainingDraftSlots()
            : max(0, $maxDraftSites - $draftCount);
        $canCreate           = $user->canCreateMoreSites();

        // Compatibilidad con la vista actual antes de rediseñarla
        $maxSites       = $isSuperAdmin ? 999 : $maxDraftSites;
        $remainingSlots = $remainingDraftSlots;

        // Clientes solo eligen $350/mes o $3,500/año; Super Admin ve todos los planes
        $selectablePlans = $isSuperAdmin
            ? BillingConfigService::plans()
            : BillingConfigService::selfServicePlans();

        $cwpConfigured = $cwp->isConfigured();
        $cwpServerIp   = (string) config('services.cwp.server_ip', '');

        return view('admin.sites.index', compact(
            'sites',
            'currentTenant',
            'maxSites',
            'remainingSlots',
            'draftCount',
            'publishedCount',
            'maxDraftSites',
            'remainingDraftSlots',
            'canCreate',
            'selectablePlans',
            'isSuperAdmin',
            'cwpConfigured',
            'cwpServerIp'
        ));
    }

    public function store(Request $request, AiWalletService $wallet): RedirectResponse
    {
        $user         = $request->user();
        $isSuperAdmin = $this->isSuperAdmin($user);

        if (!$user->canCreateMoreSites()) {
            $maxDrafts = defined(User::class . '::MAX_DRAFT_SITES') ? User::MAX_DRAFT_SITES : 2;

            return back()->with(
                'error',
                "Ya tienes {$maxDrafts} sitios en modo prueba. Publica (activa el plan de) uno de ellos para liberar un nuevo espacio."
            );
        }

        // Determinar ANTES de crear si este es el primer sitio de la cuenta del cliente
        $isFirstClientSite = !$isSuperAdmin
            && empty($user->tenant_id)
            && !$user->tenants()->exists();

        // Respaldo por si el formulario actual aún no envía plan_code
        if (!$request->filled('plan_code')) {
            $request->merge(['plan_code' => 'ia_mensual']);
        }

        // Clientes crean sitios de prueba SIN dominio propio; solo Super Admin puede definirlo al crear
        if ($isSuperAdmin && $request->filled('custom_domain')) {
            $request->merge([
                'custom_domain' => $this->normalizeDomain($request->input('custom_domain')),
            ]);
        } else {
            $request->merge(['custom_domain' => null]);
        }

        $allowedPlans     = $isSuperAdmin
            ? BillingConfigService::plans()
            : BillingConfigService::selfServicePlans();
        $allowedPlanCodes = array_keys($allowedPlans);

        $validated = $request->validate([
            'name'                     => ['required', 'string', 'max:150'],
            'plan_code'                => ['required', 'string', Rule::in($allowedPlanCodes)],
            'custom_domain'            => ['nullable', 'string', 'max:150', Rule::unique('tenants', 'custom_domain')],
            'crm_only_mode'            => ['nullable', 'boolean'],
            'source_tenant_id'         => ['nullable', 'integer', Rule::exists('tenants', 'id')],
            'clone_settings'           => ['nullable', 'boolean'],
            'clone_menus'              => ['nullable', 'boolean'],
            'clone_pages'              => ['nullable', 'boolean'],
            'clone_catalog'            => ['nullable', 'boolean'],
            'clone_blog'               => ['nullable', 'boolean'],
            'clone_media'              => ['nullable', 'boolean'],
            'clone_replace_brand_name' => ['nullable', 'boolean'],
        ], [
            'custom_domain.unique' => 'Ese dominio ya está registrado en la plataforma.',
            'plan_code.in'         => 'Solo puedes seleccionar el Plan IA Mensual ($350/mes) o el Plan IA Anual ($3,500/año).',
        ]);

        // Verificar permiso sobre el sitio a clonar (un cliente solo puede clonar sitios propios)
        $sourceTenant = null;
        if (!empty($validated['source_tenant_id'])) {
            $sourceId = (int) $validated['source_tenant_id'];
            if (!$user->canAccessTenant($sourceId)) {
                abort(403, 'No tienes permiso para duplicar el sitio seleccionado.');
            }
            $sourceTenant = Tenant::findOrFail($sourceId);
        }

        $planCode = $validated['plan_code'];
        $plan     = BillingConfigService::plan($planCode);
        $cycle    = (string) ($plan['billing_cycle'] ?? 'monthly');

        $newTenant = DB::transaction(function () use (
            $validated,
            $request,
            $user,
            $sourceTenant,
            $isSuperAdmin,
            $isFirstClientSite,
            $planCode,
            $cycle
        ) {
            $tenant = Tenant::create([
                'name'                    => trim($validated['name']),
                'slug'                    => Str::slug($validated['name']) . '-' . Str::lower(Str::random(4)),
                'custom_domain'           => !empty($validated['custom_domain']) ? $validated['custom_domain'] : null,
                'allowed_origins'         => ['*'],
                'plan'                    => $this->mapLegacyPlan($planCode),
                'plan_code'               => $planCode,
                'billing_cycle'           => $cycle,
                'billing_mode'            => $isSuperAdmin ? 'manual' : 'stripe',
                'subscription_status'     => $isSuperAdmin ? 'active' : 'draft',
                'subscription_ends_at'    => $isSuperAdmin ? ($cycle === 'annual' ? now()->addYear() : now()->addMonth()) : null,
                'monthly_chat_limit'      => 1000,
                'ai_credit_limit_mxn'     => $isSuperAdmin ? null : ($isFirstClientSite ? 10.00 : 0.00),
                'ai_unlimited'            => $isSuperAdmin,
                'ai_included_balance_mxn' => 0,
                'ai_topup_balance_mxn'    => 0,
                'ai_trial_used'           => false,
                'ai_allow_byok'           => true,
                'crm_only_mode'           => $request->boolean('crm_only_mode'),
                'is_active'               => true,
            ]);

            $user->tenants()->syncWithoutDetaching([
                $tenant->id => ['role' => 'owner'],
            ]);

            // Si es el primer sitio de un usuario recién registrado, asignarlo como su tenant principal
            if (!$isSuperAdmin && empty($user->tenant_id)) {
                $user->update(['tenant_id' => $tenant->id]);
            }

            if ($sourceTenant) {
                TenantCloner::clone($sourceTenant, $tenant, [
                    'settings'           => $request->boolean('clone_settings', true),
                    'menus'              => $request->boolean('clone_menus', true),
                    'pages'              => $request->boolean('clone_pages', true),
                    'catalog'            => $request->boolean('clone_catalog', false),
                    'blog'               => $request->boolean('clone_blog', false),
                    'media'              => $request->boolean('clone_media', true),
                    'replace_brand_name' => $request->boolean('clone_replace_brand_name', true),
                ], $user->email);
            } else {
                TenantProvisioner::provision($tenant, $user->email);
            }

            return $tenant;
        });

        // Abonar $10.00 MXN de bienvenida únicamente al primer sitio de prueba del cliente
        $trialGranted = false;
        if ($isFirstClientSite) {
            $tx = $wallet->grantTrial($newTenant, 10.00);
            $trialGranted = $tx !== null;

            if (method_exists(AiWalletService::class, 'forgetStatusCache')) {
                AiWalletService::forgetStatusCache($newTenant->id);
            }
        }

        // Cambiar automáticamente el contexto de sesión al nuevo sitio
        $request->session()->put('active_tenant_id', $newTenant->id);
        TenantContext::set($newTenant);

        $targetRoute = $newTenant->crm_only_mode ? 'admin.crm.index' : 'admin.settings.index';
        $planName    = (string) ($plan['name'] ?? $planCode);
        $trialNote   = $trialGranted ? ' Además, abonamos $10.00 MXN de saldo IA de bienvenida para que pruebes el asistente.' : '';

        $message = $sourceTenant
            ? "Sitio de prueba «{$newTenant->name}» duplicado desde «{$sourceTenant->name}» ({$planName}).{$trialNote} Cuando esté listo, activa tu plan en Suscripción & Facturas para conectar tu dominio."
            : "Sitio de prueba «{$newTenant->name}» creado ({$planName}).{$trialNote} Personalízalo y, cuando quieras publicarlo con tu dominio propio, activa tu plan en Suscripción & Facturas.";

        return redirect()
            ->route($targetRoute)
            ->with('success', $message);
    }

    /**
     * Conecta un dominio propio en CWP (cuenta webiconi -> /public_html) cuando el sitio ya está pagado.
     */
    public function connectDomain(Request $request, Tenant $tenant, CwpDomainService $cwp): RedirectResponse
    {
        $user         = $request->user();
        $isSuperAdmin = $this->isSuperAdmin($user);

        if (!$user->canAccessTenant($tenant->id)) {
            abort(403, 'No tienes permiso para administrar este sitio.');
        }

        if ($tenant->id === 1) {
            return back()->with('error', 'El dominio principal de la plataforma no se modifica desde esta herramienta.');
        }

        // Solo permitir conectar dominio cuando el sitio está pagado/activo (o por Super Admin)
        if (!$isSuperAdmin && !in_array($tenant->subscription_status, ['active', 'internal'], true)) {
            return redirect()
                ->route('admin.billing.index')
                ->with('error', "Primero activa y paga el plan de «{$tenant->name}» para poder conectar su dominio propio.");
        }

        try {
            $normalized = CwpDomainService::normalizeDomain((string) $request->input('custom_domain', ''));
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $request->merge(['custom_domain' => $normalized]);

        $request->validate([
            'custom_domain' => [
                'required',
                'string',
                'max:150',
                Rule::unique('tenants', 'custom_domain')->ignore($tenant->id),
            ],
        ], [
            'custom_domain.unique' => 'Ese dominio ya está vinculado a otro sitio en la plataforma.',
        ]);

        $result = $cwp->addDomain($tenant, $normalized);

        if (!$result['ok']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Verifica DNS y solicita certificado AutoSSL en CWP para el dominio conectado.
     */
    public function issueSsl(Request $request, Tenant $tenant, CwpDomainService $cwp): RedirectResponse
    {
        $user = $request->user();

        if (!$user->canAccessTenant($tenant->id)) {
            abort(403, 'No tienes permiso para administrar este sitio.');
        }

        if (empty($tenant->custom_domain)) {
            return back()->with('error', 'Primero conecta un dominio propio antes de solicitar el certificado SSL.');
        }

        $result = $cwp->issueAutoSsl($tenant);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    protected function isSuperAdmin(User $user): bool
    {
        return method_exists($user, 'isSuperAdmin')
            ? (bool) $user->isSuperAdmin()
            : $user->hasRole('Super Admin');
    }

    protected function mapLegacyPlan(string $planCode): string
    {
        return match ($planCode) {
            'presencia_anual'               => 'emprendedor',
            'comercial_anual', 'ia_mensual' => 'negocio',
            default                         => 'pro',
        };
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
}