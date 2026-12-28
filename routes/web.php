<?php

use App\Http\Controllers\Admin\AiContentController;
use App\Http\Controllers\Admin\AiWalletController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\ClientSiteController;
use App\Http\Controllers\Admin\CrmController;
use App\Http\Controllers\Admin\HelpChatController;
use App\Http\Controllers\Admin\IntegrationSettingsController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\PostCategoryController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\ProductAiController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Admin\TenantSwitchController;
use App\Http\Controllers\Api\GoogleAdsFeedController;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Controllers\Api\WebhookLeadController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use App\Http\Controllers\Api\WidgetController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Models\Lead;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// RUTA PÚBLICA PRINCIPAL
Route::get('/', [HomeController::class, 'index'])->name('home');

// WEBHOOKS EXTERNOS (SIN CSRF)
Route::post('/api/webhooks/stripe', [StripeWebhookController::class, 'handle'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('api.webhooks.stripe');

Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])
    ->name('api.webhooks.whatsapp.verify');

Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('api.webhooks.whatsapp.handle');

// CAPTURA UNIVERSAL DE LEADS PARA FORMULARIOS / SIMULADOR
Route::post('/api/capturar-lead', [LeadController::class, 'store']);

// SEO DINÁMICO (ROBOTS Y SITEMAP)
Route::get('/robots.txt', [RobotsController::class, 'index'])->name('robots');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// BLOG PÚBLICO
Route::middleware([EnsureModuleEnabled::class . ':blog'])->group(function () {
    Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
    Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');
});

// CATÁLOGO PÚBLICO (DOMINIO PROPIO)
Route::middleware([EnsureModuleEnabled::class . ':catalog'])->group(function () {
    Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/catalogo/categoria/{slug}', [CatalogController::class, 'category'])->name('catalog.category');
    Route::get('/catalogo/{slug}', [CatalogController::class, 'show'])->name('catalog.show');
});

Route::get('/demo-blade', function () {
    return view('demo-video');
});

Route::post('/chatbot/message', [ChatbotController::class, 'sendMessage'])
    ->middleware(['throttle:15,1', EnsureModuleEnabled::class . ':chatbot'])
    ->name('chatbot.message');

// SCRIPT EMBEBIBLE PARA SITIOS EXTERNOS
Route::get('/widget.js', [WidgetController::class, 'script'])->name('widget.script');

// ENDPOINTS API PÚBLICOS PARA WEBHOOKS EXTERNOS Y CHATBOT WIDGET
Route::prefix('api/v1')
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->group(function () {
        Route::post('/webhooks/leads', [WebhookLeadController::class, 'store'])
            ->middleware('throttle:60,1')
            ->name('api.webhooks.leads');

        Route::post('/widget/chat', [WidgetController::class, 'chat'])
            ->middleware('throttle:20,1')
            ->name('api.widget.chat');

        Route::get('/feeds/google-ads', [GoogleAdsFeedController::class, 'offlineConversions'])
            ->name('api.feeds.google-ads');
    });

// DASHBOARD (Solo Super Admin y Admin de Tenant)
Route::get('/dashboard', function () {
    $tenant = \App\Services\TenantContext::current();
    if (!$tenant) {
        return redirect()->route('admin.sites.index')
            ->with('success', '¡Correo verificado! Crea tu primer sitio de prueba para comenzar.');
    }

    $leads = Lead::latest()->take(50)->get();
    return view('dashboard', compact('leads'));
})->middleware(['auth', 'verified', 'role:Super Admin|Admin'])->name('dashboard');

// PERFIL DE USUARIO (Cualquier usuario autenticado)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// RUTAS DEL PANEL DE ADMINISTRACIÓN (Super Admin y Admin de Tenant)
Route::middleware(['auth', 'verified', 'role:Super Admin|Admin'])->prefix('admin')->name('admin.')->group(function () {

    // Páginas
    Route::get('/paginas', [PageController::class, 'index'])->name('pages.index');
    Route::get('/paginas/crear', [PageController::class, 'create'])->name('pages.create');
    Route::post('/paginas', [PageController::class, 'store'])->name('pages.store');
    Route::get('/paginas/{page}/editar', [PageController::class, 'edit'])->name('pages.edit');
    Route::put('/paginas/{page}', [PageController::class, 'update'])->name('pages.update');
    Route::delete('/paginas/{page}', [PageController::class, 'destroy'])->name('pages.destroy');

    // Menú Principal
    Route::get('/menu', [AdminMenuController::class, 'index'])->name('menu.index');
    Route::post('/menu', [AdminMenuController::class, 'store'])->name('menu.store');
    Route::put('/menu/{menuItem}', [AdminMenuController::class, 'update'])->name('menu.update');
    Route::delete('/menu/{menuItem}', [AdminMenuController::class, 'destroy'])->name('menu.destroy');
    Route::post('/menu/reorder', [AdminMenuController::class, 'reorder'])->name('menu.reorder');

    // Blog: Categorías y Entradas (libre elección desde /admin/modulos)
    Route::middleware([EnsureModuleEnabled::class . ':blog'])->group(function () {
        // Categorías siempre antes de posts
        Route::resource('posts/categorias', PostCategoryController::class)
            ->parameters(['categorias' => 'postCategory'])
            ->names('post-categories')
            ->except(['create', 'show', 'edit']);

        Route::resource('posts', AdminPostController::class)
            ->except(['show']);
    });

    // Catálogo: Extractor IA, Categorías y Productos (libre elección desde /admin/modulos)
    Route::middleware([EnsureModuleEnabled::class . ':catalog'])->group(function () {
        // Extractor IA y categorías siempre antes de productos/{product}
        Route::post('/productos/ia/extraer', [ProductAiController::class, 'extract'])
            ->name('products.ai.extract');

        Route::resource('productos/categorias', ProductCategoryController::class)
            ->parameters(['categorias' => 'category'])
            ->names('product-categories')
            ->except(['create', 'show', 'edit']);

        Route::resource('productos', ProductController::class)
            ->parameters(['productos' => 'product'])
            ->names('products')
            ->except(['show']);
    });

    // Configuración Global
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Gestor de Archivos (Multimedia)
    Route::get('/media', [MediaController::class, 'index'])->name('media.index');
    Route::post('/media', [MediaController::class, 'store'])->name('media.store');
    Route::delete('/media', [MediaController::class, 'destroy'])->name('media.destroy');
    Route::get('/api-media', [MediaController::class, 'apiIndex'])->name('media.api');

    // IA y Temas
    Route::post('/settings/test-ai', [SettingController::class, 'testAiConnection'])->name('settings.test-ai');
    Route::post('/settings/reset-ai-usage', [SettingController::class, 'resetAiUsage'])->name('settings.reset-ai-usage');
    Route::post('/ai/generate-content', [AiContentController::class, 'generate'])->name('ai.generate');
    Route::post('/ai/generate-module', [AiContentController::class, 'generateModule'])->name('ai.generate-module');
    Route::post('/ai/generate-seo', [AiContentController::class, 'generateSeo'])->name('ai.generate-seo');
    Route::post('/ai/refine-module', [AiContentController::class, 'refineModule'])->name('ai.refine-module');
    Route::post('/settings/generate-theme', [SettingController::class, 'generateTheme'])->name('settings.generate-theme');
    Route::post('/settings/generate-description', [SettingController::class, 'generateDescription'])
        ->name('settings.generate-description');
    Route::get('/settings/google-fonts', [SettingController::class, 'googleFonts'])->name('settings.google-fonts');

    // Módulo Protagonista: CRM Omnicanal & Embudo
    Route::middleware([EnsureModuleEnabled::class . ':crm'])->group(function () {
        Route::get('/crm', [CrmController::class, 'index'])->name('crm.index');
        Route::get('/crm/exportar-csv', [CrmController::class, 'exportCsv'])->name('crm.export');
        Route::get('/crm/{lead}', [CrmController::class, 'show'])->name('crm.show');
        Route::patch('/crm/{lead}/etapa', [CrmController::class, 'updateStage'])->name('crm.update-stage');
        Route::post('/crm/{lead}/notas', [CrmController::class, 'storeNote'])->name('crm.store-note');
        Route::post('/crm/{lead}/whatsapp', [CrmController::class, 'replyWhatsapp'])->name('crm.reply-whatsapp');
    });

    // Centro de Integraciones: Widget JS, Webhook Entrada/Salida, Meta CAPI y Google Ads
    Route::get('/integraciones', [IntegrationSettingsController::class, 'index'])->name('integrations.index');
    Route::put('/integraciones', [IntegrationSettingsController::class, 'update'])->name('integrations.update');
    Route::post('/integraciones/regenerar-key', [IntegrationSettingsController::class, 'regenerateKey'])->name('integrations.regenerate-key');
    Route::post('/integraciones/regenerar-google-feed', [IntegrationSettingsController::class, 'regenerateGoogleFeedToken'])
        ->name('integrations.regenerate-google-feed');

    // Gestión de Clientes Multi-Tenant (EXCLUSIVO para Super Admin)
    Route::middleware(['role:Super Admin'])->group(function () {
        Route::get('/clientes', [TenantController::class, 'index'])->name('tenants.index');
        Route::post('/clientes', [TenantController::class, 'store'])->name('tenants.store');
        Route::post('/clientes/billing-settings', [TenantController::class, 'updateBillingSettings'])->name('tenants.billing-settings');
        Route::put('/clientes/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
        Route::patch('/clientes/{tenant}/toggle', [TenantController::class, 'toggleStatus'])->name('tenants.toggle');
        Route::patch('/clientes/{tenant}/billing-config', [TenantController::class, 'updateTenantBilling'])->name('tenants.billing-config');
        Route::post('/clientes/{tenant}/manual-payment', [TenantController::class, 'recordManualPayment'])->name('tenants.manual-payment');
        Route::post('/clientes/{tenant}/recargar-ia', [TenantController::class, 'topupAiCredit'])->name('tenants.ai-topup');
        Route::post('/clientes/{tenant}/reiniciar-ia', [TenantController::class, 'resetAiUsage'])->name('tenants.ai-reset');
        Route::post('/clientes/{tenant}/ceder', [TenantController::class, 'handover'])->name('tenants.handover');
    });

    // Cambio rápido de sitio activo (disponible para Super Admin y Admin con múltiples sitios)
    Route::post('/cambiar-sitio/{tenant}', [TenantSwitchController::class, 'switch'])
        ->name('tenants.switch');

    // Panel "Mis Sitios" y creación de sitios adicionales por el propio cliente
    Route::get('/mis-sitios', [ClientSiteController::class, 'index'])->name('sites.index');
    Route::post('/mis-sitios', [ClientSiteController::class, 'store'])->name('sites.store');

    Route::post('/mis-sitios/{tenant}/conectar-dominio', [ClientSiteController::class, 'connectDomain'])
        ->name('sites.connect-domain');
    Route::post('/mis-sitios/{tenant}/activar-ssl', [ClientSiteController::class, 'issueSsl'])
        ->name('sites.issue-ssl');

    // Billetera de IA & Facturación (Stripe + Manual SPEI)
    Route::get('/ia-saldo', [AiWalletController::class, 'index'])->name('ai-wallet.index');
    Route::post('/ia-saldo/comprar/{pack}', [AiWalletController::class, 'checkout'])->name('ai-wallet.checkout');

    Route::get('/facturacion', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/facturacion/suscribir/{plan}', [BillingController::class, 'subscribe'])->name('billing.subscribe');
    Route::post('/facturacion/manual/{plan}', [BillingController::class, 'requestManual'])->name('billing.manual-request');
    Route::post('/facturacion/portal', [BillingController::class, 'portal'])->name('billing.portal');

    // Asistente IA y Guías Contextuales del Panel (sin consumo de saldo del tenant)
    Route::post('/ayuda-chat', [HelpChatController::class, 'sendMessage'])
        ->middleware('throttle:20,1')
        ->name('help-chat.send');

    Route::get('/ayuda-guia/{slug}', [HelpChatController::class, 'showGuide'])
        ->name('help-chat.guide');

    // Gestor de Módulos y Tienda de Herramientas
    Route::get('/modulos', [ModuleController::class, 'index'])->name('modules.index');
    Route::patch('/modulos/{moduleKey}/toggle', [ModuleController::class, 'toggle'])->name('modules.toggle');

    Route::middleware(['role:Super Admin'])->group(function () {
        Route::patch('/modulos/{moduleKey}/licencia', [ModuleController::class, 'grantAddon'])
            ->name('modules.grant');
    });

    // Manual de Uso del CMS (respaldo directo)
    Route::get('/manual', function () {
        return view('admin.manual.index');
    })->name('manual.index');
});

// ELIMINACIÓN DE LEADS
Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])
    ->middleware(['auth', 'verified', 'role:Super Admin|Admin'])
    ->name('leads.destroy');

// VISTA PREVIA PÚBLICA POR TENANT (Ideal para local 127.0.0.1 y clientes sin dominio propio aún)
Route::prefix('s/{tenantSlug}')->name('tenant.preview.')->group(function () {
    Route::get('/', function (Request $request, string $tenantSlug) {
        return app(HomeController::class)->index($request);
    })->name('home');

    Route::get('/robots.txt', [RobotsController::class, 'index'])->name('robots');
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

    // Blog en vista previa (/s/{tenantSlug}/blog)
    Route::middleware([EnsureModuleEnabled::class . ':blog'])->group(function () {
        Route::get('/blog', function (Request $request, string $tenantSlug) {
            return app(BlogController::class)->index($request);
        })->name('blog.index');

        Route::get('/blog/{slug}', function (string $tenantSlug, string $slug) {
            return app(BlogController::class)->show($slug);
        })->name('blog.show');
    });

    // Catálogo en vista previa (/s/{tenantSlug}/catalogo)
    Route::middleware([EnsureModuleEnabled::class . ':catalog'])->group(function () {
        Route::get('/catalogo', function (Request $request, string $tenantSlug) {
            return app(CatalogController::class)->index($request);
        })->name('catalog.index');

        Route::get('/catalogo/categoria/{slug}', function (Request $request, string $tenantSlug, string $slug) {
            return app(CatalogController::class)->category($request, $slug);
        })->name('catalog.category');

        Route::get('/catalogo/{slug}', function (Request $request, string $tenantSlug, string $slug) {
            return app(CatalogController::class)->show($request, $slug);
        })->name('catalog.show');
    });

    Route::get('/{slug}', function (string $tenantSlug, string $slug) {
        return app(PageController::class)->show($slug);
    })->name('pages.show');
});

require __DIR__ . '/auth.php';

// RUTA DINÁMICA CATCH-ALL (Siempre al final absoluto del archivo)
Route::get('/{slug}', [PageController::class, 'show'])->name('pages.show');