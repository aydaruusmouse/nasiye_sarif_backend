<?php

namespace Tests\Feature;

use App\Models\AppAccount;
use App\Models\ExchangeAttempt;
use App\Models\ExchangeJob;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\User;
use App\Services\LicenseJwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExchangeHandoffTest extends TestCase
{
    use RefreshDatabase;

    private AppAccount $account;

    private License $license;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = AppAccount::query()->create([
            'phone' => '252634000000',
            'username' => 'Mustaqbal',
            'password' => 'secret123',
        ]);
        $this->license = License::query()->create([
            'app_account_id' => $this->account->id,
            'key_hash' => hash('sha256', 'k'),
            'max_activations' => 3,
            'expires_at' => now()->addMonth(),
        ]);
    }

    private function device(string $deviceId): string
    {
        LicenseActivation::query()->create([
            'license_id' => $this->license->id,
            'device_id' => $deviceId,
            'activated_at' => now(),
        ]);

        return app(LicenseJwtService::class)->issue($this->license, $deviceId, $this->account);
    }

    private function handOff(string $token, string $clientId = 'c-1'): array
    {
        return $this->withToken($token)->postJson('/api/v1/exchange/jobs', [
            'device_id' => 'main',
            'client_id' => $clientId,
            'usd' => '1.37',
            'slsh' => '15755',
            'rate' => '11500',
            'exchanger' => '634111222',
            'tixraac' => '15326537922',
        ])->assertOk()->json('job');
    }

    public function test_main_hands_off_helper_exchanges_and_main_reads_result(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');

        $job = $this->handOff($main);
        $this->assertSame('pending', $job['status']);
        // Re-sent after a lost response: still one job.
        $this->assertSame($job['id'], $this->handOff($main)['id']);
        $this->assertSame(1, ExchangeJob::query()->count());

        // The main phone never gets its own job back.
        $this->withToken($main)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'main'])
            ->assertOk()->assertJson(['job' => null]);

        $claimed = $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])
            ->assertOk()->json('job');
        $this->assertSame($job['id'], $claimed['id']);
        $this->assertSame('15755', (string) $claimed['slsh']);
        $this->assertSame('634111222', $claimed['exchanger']);

        // Claimed: nobody else gets it.
        $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])
            ->assertOk()->assertJson(['job' => null]);

        $this->withToken($helper)->postJson("/api/v1/exchange/jobs/{$job['id']}/result", [
            'device_id' => 'helper', 'status' => 'done', 'message' => 'Waad ku guulaysatay',
        ])->assertOk();

        $status = $this->withToken($main)->postJson('/api/v1/exchange/jobs/status', [
            'device_id' => 'main', 'ids' => [$job['id']],
        ])->assertOk()->json('jobs.0');
        $this->assertSame('done', $status['status']);
        $this->assertStringStartsWith('Helper •••', $status['helper']);
    }

    public function test_main_takes_back_an_unclaimed_job_but_never_a_claimed_one(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');

        $first = $this->handOff($main, 'c-1');
        $this->withToken($main)->postJson("/api/v1/exchange/jobs/{$first['id']}/take-back", ['device_id' => 'main'])
            ->assertOk()->assertJsonPath('job.status', 'failed');
        // Gone from the line: no helper gets it.
        $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])
            ->assertOk()->assertJson(['job' => null]);

        $second = $this->handOff($main, 'c-2');
        // Only the phone that handed it over.
        $this->withToken($helper)->postJson("/api/v1/exchange/jobs/{$second['id']}/take-back", ['device_id' => 'helper'])
            ->assertNotFound();
        $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])
            ->assertOk()->assertJsonPath('job.id', $second['id']);
        // Claimed: it stays with the helper.
        $this->withToken($main)->postJson("/api/v1/exchange/jobs/{$second['id']}/take-back", ['device_id' => 'main'])
            ->assertStatus(409)->assertJsonPath('job.status', 'claimed');
    }

    public function test_retry_goes_back_to_pending_until_the_try_limit(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');
        $id = $this->handOff($main)['id'];

        for ($try = 1; $try <= ExchangeJob::MAX_TRIES; $try++) {
            $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])
                ->assertOk()->assertJsonPath('job.id', $id);
            $this->withToken($helper)->postJson("/api/v1/exchange/jobs/{$id}/result", [
                'device_id' => 'helper', 'status' => 'retry',
            ])->assertOk();
        }

        $this->assertSame('failed', ExchangeJob::query()->find($id)->status);
    }

    public function test_unconfirmed_is_never_handed_out_again(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');
        $id = $this->handOff($main)['id'];

        $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])->assertOk();
        $this->withToken($helper)->postJson("/api/v1/exchange/jobs/{$id}/result", [
            'device_id' => 'helper', 'status' => 'unconfirmed',
        ])->assertOk();

        $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])
            ->assertOk()->assertJson(['job' => null]);
        // A late duplicate report changes nothing.
        $this->withToken($helper)->postJson("/api/v1/exchange/jobs/{$id}/result", [
            'device_id' => 'helper', 'status' => 'retry',
        ])->assertOk()->assertJsonPath('job.status', 'unconfirmed');
    }

    public function test_stale_claim_becomes_unconfirmed(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');
        $id = $this->handOff($main)['id'];
        $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])->assertOk();

        $this->travel(ExchangeJob::CLAIM_TIMEOUT_MINUTES + 1)->minutes();

        $this->withToken($main)->postJson('/api/v1/exchange/jobs/status', ['device_id' => 'main', 'ids' => [$id]])
            ->assertOk()->assertJsonPath('jobs.0.status', 'unconfirmed');
    }

    public function test_other_accounts_and_bad_tokens_are_refused(): void
    {
        $main = $this->device('main');
        $id = $this->handOff($main)['id'];

        $this->flushHeaders()->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'main'])->assertStatus(401);
        $this->withToken($main)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'someone-else'])
            ->assertStatus(403);

        $other = AppAccount::query()->create(['phone' => '252634999999', 'username' => 'Other', 'password' => 'secret123']);
        $otherLicense = License::query()->create([
            'app_account_id' => $other->id, 'key_hash' => hash('sha256', 'o'), 'max_activations' => 1,
            'expires_at' => now()->addMonth(),
        ]);
        LicenseActivation::query()->create(['license_id' => $otherLicense->id, 'device_id' => 'x', 'activated_at' => now()]);
        $otherToken = app(LicenseJwtService::class)->issue($otherLicense, 'x', $other);

        $this->withToken($otherToken)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'x'])
            ->assertOk()->assertJson(['job' => null]);
        $this->withToken($otherToken)->postJson("/api/v1/exchange/jobs/{$id}/result", [
            'device_id' => 'x', 'status' => 'done',
        ])->assertNotFound();
    }

    public function test_attempts_are_stored_once(): void
    {
        $main = $this->device('main');
        $payload = [
            'device_id' => 'main',
            'attempts' => [[
                'id' => 'a-1', 'at_ms' => now()->getTimestampMs(), 'usd' => '1', 'slsh' => '11500',
                'status' => 'success', 'source' => 'sms', 'job_id' => null, 'message' => '',
            ]],
        ];
        $this->withToken($main)->postJson('/api/v1/exchange/attempts', $payload)->assertOk();
        $this->withToken($main)->postJson('/api/v1/exchange/attempts', $payload)->assertOk();

        $this->assertSame(1, ExchangeAttempt::query()->count());
        $this->assertSame('11500', ExchangeAttempt::query()->first()->slsh);
    }

    public function test_portal_exchange_page_lists_jobs_and_attempts(): void
    {
        $main = $this->device('main');
        $this->handOff($main);
        $this->withToken($main)->postJson('/api/v1/exchange/attempts', [
            'device_id' => 'main',
            'attempts' => [[
                'id' => 'a-1', 'at_ms' => now()->getTimestampMs(), 'usd' => '1', 'slsh' => '11500',
                'status' => 'failed', 'source' => 'sms', 'message' => 'Fadlan isku day mar kale',
            ]],
        ])->assertOk();

        $this->flushHeaders()->actingAs(User::factory()->create())->get('/portal/exchange')
            ->assertOk()
            ->assertSee('15,755 SLSH')
            ->assertSee('Fadlan isku day mar kale')
            ->assertSee('Mustaqbal');
    }

    public function test_flow_with_built_in_exchanger_hands_off_without_a_number(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');

        $this->withToken($main)->postJson('/api/v1/exchange/jobs', [
            'device_id' => 'main', 'client_id' => 'c-9', 'usd' => '2', 'slsh' => '23000',
            'rate' => '11500', 'exchanger' => '',
        ])->assertOk()->assertJsonPath('job.status', 'pending');

        $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])
            ->assertOk()->assertJsonPath('job.slsh', '23000')->assertJsonPath('job.exchanger', '');
    }

    public function test_empty_exchanger_uses_the_accounts_exchange_number(): void
    {
        $this->account->forceFill(['exchange_number' => '63 355 144'])->save();
        $main = $this->device('main');
        $helper = $this->device('helper');

        $this->withToken($main)->postJson('/api/v1/exchange/jobs', [
            'device_id' => 'main', 'client_id' => 'c-10', 'usd' => '1', 'slsh' => '11500', 'rate' => '11500',
        ])->assertOk();

        $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])
            ->assertOk()->assertJsonPath('job.exchanger', '63355144');
    }

    public function test_heartbeat_tells_the_phone_its_exchange_number(): void
    {
        $this->account->forceFill(['exchange_number' => '355144'])->save();
        $main = $this->device('main');

        $this->withToken($main)->postJson('/api/v1/device/heartbeat', [
            'device_id' => 'main', 'monitor_running' => true,
        ])->assertOk()->assertJsonPath('account.exchange_number', '355144');
    }

    public function test_helper_lists_waiting_and_own_jobs_without_claiming(): void
    {
        $main = $this->device('main');
        $helper = $this->device('helper');
        $other = $this->device('other');

        $first = $this->handOff($main, 'c-1');
        $second = $this->handOff($main, 'c-2');
        $third = $this->handOff($main, 'c-3');

        // Helper takes the first; another helper takes the second and finishes it.
        $this->withToken($helper)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'helper'])->assertOk();
        $this->withToken($other)->postJson('/api/v1/exchange/jobs/claim', ['device_id' => 'other'])->assertOk();
        $this->withToken($other)->postJson("/api/v1/exchange/jobs/{$second['id']}/result", ['device_id' => 'other', 'status' => 'done'])->assertOk();

        $res = $this->withToken($helper)->postJson('/api/v1/exchange/jobs/mine', ['device_id' => 'helper'])->assertOk();
        $this->assertSame([$third['id']], array_column($res->json('queue'), 'id'));
        $this->assertSame(1, $res->json('queue.0.position'));
        $this->assertSame([$first['id']], array_column($res->json('jobs'), 'id'));
        $this->assertSame('claimed', $res->json('jobs.0.status'));
        $this->assertNotNull($res->json('jobs.0.claimed_at_ms'));

        // Looking never claims: the third job is still waiting.
        $this->assertSame('pending', ExchangeJob::query()->find($third['id'])->status);

        // The main phone never sees its own hand-offs as waiting work.
        $this->withToken($main)->postJson('/api/v1/exchange/jobs/mine', ['device_id' => 'main'])
            ->assertOk()->assertJson(['queue' => [], 'jobs' => []]);

        // Another device's token can't read this list.
        $this->withToken($other)->postJson('/api/v1/exchange/jobs/mine', ['device_id' => 'helper'])->assertForbidden();
    }
}
