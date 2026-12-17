<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UssdFlow;
use Illuminate\Database\Seeder;

/**
 * Basic data for a fresh Nasiye Sarif server. Safe to run again: nothing that exists is changed.
 *
 *   PORTAL_ADMIN_EMAIL=… PORTAL_ADMIN_PASSWORD=… php artisan db:seed --force
 */
class NasiyeSarifSeeder extends Seeder
{
    /** Placeholder password in .env.example: never accepted on a live server. */
    private const DEFAULT_PASSWORD = 'change-me-portal-now';

    public function run(): void
    {
        $this->portalAdmin();
        $this->exchangeFlow();
    }

    private function portalAdmin(): void
    {
        $email = trim((string) env('PORTAL_ADMIN_EMAIL', ''));
        $password = (string) env('PORTAL_ADMIN_PASSWORD', '');

        if (User::query()->where('email', $email)->exists()) {
            $this->command?->info("Portal admin {$email} already exists — unchanged.");

            return;
        }
        if ($email === '' || strlen($password) < 10 || $password === self::DEFAULT_PASSWORD) {
            $this->command?->error(
                'Portal admin NOT created: set PORTAL_ADMIN_EMAIL and PORTAL_ADMIN_PASSWORD '
                .'(10+ characters, not the example one) in .env, then run db:seed again.'
            );

            return;
        }

        User::query()->create(['name' => 'Portal Admin', 'email' => $email, 'password' => $password]);
        $this->command?->info("Portal admin created: {$email}");
    }

    /**
     * The *277* cash exchange every phone runs: dial with the exchanger and the shillings, then
     * the PIN the popup asks for. Phones pick it in Settings → Transfer method → Other USSD.
     * Success / failure words stay empty until copied from a real *277* screen on the portal.
     */
    private function exchangeFlow(): void
    {
        $flow = UssdFlow::query()->firstOrCreate(
            ['key' => 'cash-277'],
            [
                'name' => 'Cash exchange *277*',
                'description' => 'Dollars to shillings with the exchanger: *277*exchanger*shillings# then PIN.',
                'steps' => [
                    ['type' => 'dial', 'value' => '*277*{RECIPIENT}*{AMOUNT}#'],
                    ['type' => 'pin1', 'value' => null],
                ],
                'recipient_label' => 'Exchanger number',
                'is_active' => true,
                'sort_order' => 0,
            ],
        );
        $this->command?->info(
            $flow->wasRecentlyCreated
                ? 'Flow “Cash exchange *277*” created (key cash-277).'
                : 'Flow cash-277 already exists — unchanged.'
        );
    }
}
