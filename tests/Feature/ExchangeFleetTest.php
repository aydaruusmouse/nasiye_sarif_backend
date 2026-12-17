<?php

namespace Tests\Feature;

use App\Models\AppAccount;
use App\Models\DeviceStatus;
use App\Models\ExchangeJob;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\User;
use App\Models\UssdFlow;
use App\Services\LicenseJwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExchangeFleetTest extends TestCase
{
    use RefreshDatabase;

    private AppAccount $account;

    private License $license;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = AppAccount::query()->create([
            'phone' => '252634000000', 'username' => 'Mustaqbal', 'password' => 'secret123', 'exchange_number' => '355144',
        ]);
        $this->license = License::query()->create([
            'app_account_id' => $this->account->id, 'key_hash' => hash('sha256', 'k'),
            'max_activations' => 5, 'expires_at' => now()->addMonth(),
        ]);
    }

    private function device(string $id): string
    {
        LicenseActivation::query()->create(['license_id' => $this->license->id, 'device_id' => $id, 'activated_at' => now()]);

        return app(LicenseJwtService::class)->issue($this->license, $id, $this->account);
    }

    private function job(string $main, string $slsh = '11500'): int
    {
        return $this->withToken($main)->postJson('/api/v1/exchange/jobs', [
            'device_id' => 'main', 'client_id' => uniqid('c', true), 'usd' => '1', 'slsh' => $slsh, 'rate' => '11500',
        ])->assertOk()->json('job.id');
    }

    private function claim(string $token, string $device, array $extra = []): ?array
    {
        return $this->withToken($token)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => $device] + $extra)
            ->assertOk()->json('job');
    }

    public function test_helper_only_gets_jobs_it_can_pay_for(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');
        $this->job($main, '23000');

        $this->assertNull($this->claim($helper, 'helper', ['slsh_balance' => 20000]));
        $this->assertNotNull($this->claim($helper, 'helper', ['slsh_balance' => 50000]));
        $this->assertSame('50000', DeviceStatus::query()->where('device_id', 'helper')->first()->slsh_balance);
    }

    public function test_fresh_job_goes_to_the_helper_with_more_chances_then_to_anyone(): void
    {
        $main = $this->device('main');
        $a = $this->device('helper-a');
        $b = $this->device('helper-b');
        // helper-b checked in with 3 chances left; helper-a has only 1.
        $this->claim($b, 'helper-b', ['chances_left' => 3]);
        $this->job($main);

        $this->assertNull($this->claim($a, 'helper-a', ['chances_left' => 1]));

        // Nobody took it within the grace time: any helper may.
        $this->travel(30)->seconds();
        $this->claim($b, 'helper-b', ['chances_left' => 3]); // keeps b "active" but b's request already passed
        ExchangeJob::query()->update(['status' => 'pending', 'helper_device_id' => null]);
        $this->assertNotNull($this->claim($a, 'helper-a', ['chances_left' => 1]));
    }

    public function test_heartbeat_gives_the_main_phone_fleet_summary_and_alerts(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');
        $this->claim($helper, 'helper', ['chances_left' => 2, 'chances_limit' => 3]);
        $this->job($main);
        $this->travel(11)->minutes();

        $summary = $this->withToken($main)->postJson('/api/v1/device/heartbeat', [
            'device_id' => 'main', 'monitor_running' => true, 'exchange_role' => 'main',
            'chances_limit' => 3, 'chances_left' => 0, 'sim_count' => 1,
        ])->assertOk()->json('exchange');

        $this->assertSame(1, $summary['waiting_jobs']);
        $this->assertSame(1, $summary['helpers']);
        $this->assertSame(0, $summary['helpers_online']); // last seen 11 min ago
        $texts = collect($summary['alerts'])->pluck('text')->implode(' | ');
        $this->assertStringContainsString('waiting more than 10 min', $texts);
        $this->assertStringContainsString('offline since', $texts);
        $this->assertStringContainsString('used today', $texts);
    }

    public function test_max_devices_can_be_changed_but_not_below_phones_in_use(): void
    {
        $admin = User::factory()->create();
        $this->device('main');
        $this->device('helper');

        $this->actingAs($admin)->post("/portal/licenses/{$this->license->id}/max-devices", ['max_activations' => 1])
            ->assertSessionHasErrors('max_activations');
        $this->actingAs($admin)->post("/portal/licenses/{$this->license->id}/max-devices", ['max_activations' => 8])
            ->assertSessionHasNoErrors();
        $this->assertSame(8, $this->license->fresh()->max_activations);
    }

    public function test_limit_words_reach_the_phones(): void
    {
        UssdFlow::query()->create([
            'key' => 'cash-277', 'name' => 'Cash', 'is_active' => true, 'limit_words' => "xadka maanta\nlimit reached",
            'steps' => [['type' => 'dial', 'value' => '*277*{RECIPIENT}*{AMOUNT}#'], ['type' => 'pin2', 'value' => null]],
        ]);
        $flow = collect(UssdFlow::catalog())->firstWhere('key', 'cash-277');
        $this->assertSame(['xadka maanta', 'limit reached'], $flow['limit_words']);
    }

    public function test_exchange_page_shows_phones_report_and_reply_text(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');
        $this->claim($helper, 'helper', ['chances_left' => 2, 'chances_limit' => 3, 'slsh_balance' => 250000]);
        $this->withToken($main)->postJson('/api/v1/exchange/attempts', [
            'device_id' => 'main',
            'attempts' => [
                ['id' => 'a1', 'at_ms' => now()->getTimestampMs(), 'usd' => '1', 'slsh' => '11500', 'status' => 'success', 'source' => 'sms', 'message' => 'Waxaad u sarifatay 11500'],
                ['id' => 'a2', 'at_ms' => now()->getTimestampMs(), 'usd' => '2', 'slsh' => '23000', 'status' => 'limit', 'source' => 'sms', 'message' => 'Xadka maanta waa dhamaaday'],
            ],
        ])->assertOk();

        $this->flushHeaders()->actingAs(User::factory()->create())->get('/portal/exchange')
            ->assertOk()
            ->assertSee('Helper')
            ->assertSee('250,000')
            ->assertSee('$1.00')
            ->assertSee('Daily limit')
            ->assertSee('Xadka maanta waa dhamaaday');
    }
}
