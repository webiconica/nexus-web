<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CheckManualSubscriptionExpirations extends Command
{
    protected $signature   = 'tenants:check-manual-expirations';
    protected $description = 'Envía recordatorios y marca past_due/suspendido a tenants con cobro manual vencido';

    public function handle(): int
    {
        $now = now();

        // 1. Recordatorios a 7 y 3 días de vencer
        foreach ([7, 3] as $days) {
            $targetDate = $now->copy()->addDays($days)->toDateString();

            $expiring = Tenant::where('id', '!=', 1)
                ->where('billing_mode', 'manual')
                ->where('subscription_status', 'active')
                ->whereDate('subscription_ends_at', $targetDate)
                ->get();

            foreach ($expiring as $tenant) {
                $this->notifyOwner(
                    $tenant,
                    "Tu plan vence en {$days} días — {$tenant->name}",
                    "Hola,\n\nTu {$tenant->planName()} para «{$tenant->name}» vence el {$tenant->subscription_ends_at->format('d/m/Y')}.\n"
                    . "Realiza tu renovación para mantener tu sitio y CRM activos sin interrupciones.\n\nEquipo Webicónica"
                );
            }
        }

        // 2. Pasar a past_due al vencer
        $expired = Tenant::where('id', '!=', 1)
            ->where('billing_mode', 'manual')
            ->where('subscription_status', 'active')
            ->whereNotNull('subscription_ends_at')
            ->where('subscription_ends_at', '<', $now)
            ->get();

        foreach ($expired as $tenant) {
            $tenant->update(['subscription_status' => 'past_due']);
            $this->notifyOwner(
                $tenant,
                "Suscripción vencida — {$tenant->name}",
                "Hola,\n\nTu {$tenant->planName()} para «{$tenant->name}» venció el {$tenant->subscription_ends_at->format('d/m/Y')}.\n"
                . "Tienes 5 días de gracia antes de la pausa temporal del servicio.\n\nEquipo Webicónica"
            );
        }

        // 3. Suspender tras 5 días de gracia vencidos
        $graceLimit = $now->copy()->subDays(5);
        $toSuspend  = Tenant::where('id', '!=', 1)
            ->where('billing_mode', 'manual')
            ->where('subscription_status', 'past_due')
            ->where('is_active', true)
            ->whereNotNull('subscription_ends_at')
            ->where('subscription_ends_at', '<', $graceLimit)
            ->get();

        foreach ($toSuspend as $tenant) {
            $tenant->update([
                'subscription_status' => 'canceled',
                'is_active'           => false,
            ]);
        }

        $this->info("Revisados: {$expired->count()} vencidos, {$toSuspend->count()} suspendidos.");

        return self::SUCCESS;
    }

    protected function notifyOwner(Tenant $tenant, string $subject, string $body): void
    {
        $email = (string) User::where('tenant_id', $tenant->id)->value('email');
        if ($email === '') {
            return;
        }

        try {
            Mail::raw($body, function ($msg) use ($email, $subject) {
                $msg->to($email)->subject($subject);
            });
        } catch (\Throwable $e) {
            Log::warning("Error enviando aviso vencimiento manual a {$email}: " . $e->getMessage());
        }
    }
}