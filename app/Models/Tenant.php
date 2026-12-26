<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use App\Services\BillingConfigService;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'custom_domain',
        'api_key',
        'allowed_origins',
        'plan',
        'monthly_chat_limit',
        'crm_only_mode',
        'is_active',
        'outbound_webhook_url',
        'outbound_webhook_secret',
        'meta_pixel_id',
        'meta_capi_token',
        'meta_capi_events',
        'google_ads_id',
        'google_ads_conversion_label',
        'google_ads_feed_token',
        'google_ads_events',
        'whatsapp_phone_number_id',
        'whatsapp_business_account_id',
        'whatsapp_access_token',
        'whatsapp_verify_token',
        'ai_credit_limit_mxn',
        'ai_allow_byok',
        'ai_included_balance_mxn',
        'ai_topup_balance_mxn',
        'ai_unlimited',
        'ai_trial_used',
        'ai_cycle_renews_at',
        'stripe_customer_id',
        'stripe_subscription_id',
        'billing_cycle',
        'subscription_status',
        'trial_ends_at',
        'subscription_ends_at',
        'annual_bonus_granted',
        'plan_code',
        'billing_mode',
        'allow_stripe_billing',
        'allow_manual_billing',
        'last_manual_payment_at',
        'manual_billing_notes',
        'cwp_domain_status',
        'cwp_ssl_status',
        'cwp_last_error',
    ];

    protected $casts = [
        'allowed_origins'       => 'array',
        'meta_capi_events'      => 'array',
        'google_ads_events'     => 'array',
        'crm_only_mode'         => 'boolean',
        'is_active'             => 'boolean',
        'meta_capi_token'       => 'encrypted',
        'whatsapp_access_token' => 'encrypted',
        'ai_credit_limit_mxn' => 'float',
        'ai_allow_byok'       => 'boolean',
        'ai_included_balance_mxn' => 'float',
        'ai_topup_balance_mxn'    => 'float',
        'ai_unlimited'            => 'boolean',
        'ai_trial_used'           => 'boolean',
        'ai_cycle_renews_at'      => 'datetime',
        'trial_ends_at'        => 'datetime',
        'subscription_ends_at' => 'datetime',
        'annual_bonus_granted' => 'boolean',
        'allow_stripe_billing'   => 'boolean',
        'allow_manual_billing'   => 'boolean',
        'last_manual_payment_at' => 'datetime',
        'cwp_synced_at' => 'datetime',
    ];

    public function manualPayments(): HasMany
    {
        return $this->hasMany(TenantManualPayment::class)->latest('paid_at');
    }

    public function planDefinition(): array
    {
        return BillingConfigService::plan($this->plan_code ?: 'ia_mensual');
    }

    public function planName(): string
    {
        return (string) ($this->planDefinition()['name'] ?? 'Plan IA Mensual');
    }

    public function isAnnualOnlyPlan(): bool
    {
        return ($this->planDefinition()['allowed_cycles'] ?? []) === ['annual'];
    }

    public function includesMonthlyAi(): bool
    {
        return (bool) ($this->planDefinition()['includes_ai'] ?? false);
    }

    public function monthlyAiGrantMxn(): float
    {
        return (float) ($this->planDefinition()['monthly_ai_grant_mxn'] ?? 0.0);
    }

    public function annualAiBonusMxn(): float
    {
        return (float) ($this->planDefinition()['annual_ai_bonus_mxn'] ?? 0.0);
    }

    public function trialDays(): int
    {
        return (int) ($this->planDefinition()['trial_days'] ?? 0);
    }

    public function maxPages(): ?int
    {
        $limit = $this->planDefinition()['max_pages'] ?? null;

        return $limit !== null ? (int) $limit : null;
    }

    public function hasPlanFeature(string $feature): bool
    {
        if ($this->id === 1 || $this->plan_code === 'internal') {
            return true;
        }

        return (bool) ($this->planDefinition()['features'][$feature] ?? false);
    }

    public function isManualBilling(): bool
    {
        return $this->billing_mode === 'manual';
    }

    public function isStripeBilling(): bool
    {
        return $this->billing_mode === 'stripe';
    }

    public function canUseStripeBilling(?string $targetPlanCode = null): bool
    {
        return BillingConfigService::isStripeEnabled($targetPlanCode ?? $this->plan_code, $this);
    }

    public function canUseManualBilling(?string $targetPlanCode = null): bool
    {
        return BillingConfigService::isManualEnabled($targetPlanCode ?? $this->plan_code, $this);
    }

    public function aiTotalBalanceMxn(): float
    {
        return round(
            (float) ($this->ai_included_balance_mxn ?? 0) + (float) ($this->ai_topup_balance_mxn ?? 0),
            4
        );
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'tenant_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant) {
            if (empty($tenant->api_key)) {
                $tenant->api_key = 'wk_live_' . Str::random(40);
            }
            if (empty($tenant->whatsapp_verify_token)) {
                $tenant->whatsapp_verify_token = 'wk_wa_' . Str::random(24);
            }
            if (empty($tenant->google_ads_feed_token)) {
                $tenant->google_ads_feed_token = 'wk_gads_' . Str::random(32);
            }
        });
    }
}