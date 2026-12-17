<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UssdFlow;
use Database\Seeders\NasiyeSarifSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NasiyeSarifSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedWith(string $email, string $password): void
    {
        putenv("PORTAL_ADMIN_EMAIL={$email}");
        putenv("PORTAL_ADMIN_PASSWORD={$password}");
        $_ENV['PORTAL_ADMIN_EMAIL'] = $_SERVER['PORTAL_ADMIN_EMAIL'] = $email;
        $_ENV['PORTAL_ADMIN_PASSWORD'] = $_SERVER['PORTAL_ADMIN_PASSWORD'] = $password;
        $this->seed(NasiyeSarifSeeder::class);
    }

    public function test_example_password_never_creates_an_admin(): void
    {
        $this->seedWith('admin@example.com', 'change-me-portal-now');
        $this->assertSame(0, User::query()->count());
        // The flow is still created.
        $this->assertTrue(UssdFlow::query()->where('key', 'cash-277')->exists());
    }

    public function test_creates_admin_and_277_flow_once(): void
    {
        $this->seedWith('owner@sarif.test', 'a-long-real-password');
        $this->seedWith('owner@sarif.test', 'a-long-real-password');

        $this->assertSame(1, User::query()->count());
        $this->assertSame(1, UssdFlow::query()->where('key', 'cash-277')->count());

        // The phone downloads it in the shape its send engine runs: dial first, then the popup PIN.
        $flow = collect(UssdFlow::catalog())->firstWhere('key', 'cash-277');
        $this->assertSame('*277*{RECIPIENT}*{AMOUNT}#', $flow['steps'][0]['value']);
        $this->assertSame('pin1', $flow['steps'][1]['type']);
        $this->assertSame('Exchanger number', $flow['recipient_label']);
    }

    public function test_an_edited_flow_is_not_overwritten(): void
    {
        $this->seedWith('owner@sarif.test', 'a-long-real-password');
        UssdFlow::query()->where('key', 'cash-277')->update(['success_words' => 'waad ku guulaysatay']);

        $this->seedWith('owner@sarif.test', 'a-long-real-password');

        $this->assertSame('waad ku guulaysatay', UssdFlow::query()->where('key', 'cash-277')->value('success_words'));
    }
}
