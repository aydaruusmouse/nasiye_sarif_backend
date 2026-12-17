<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\AppAccount;
use App\Models\DeviceEvent;
use App\Models\DeviceStatus;
use App\Models\License;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Search bars on every portal table: server search on paged tables, the bar on all the others. */
class TableSearchTest extends TestCase
{
    use RefreshDatabase;

    private function agent(string $name, string $code, string $phone): Agent
    {
        return Agent::query()->create([
            'name' => $name, 'code' => $code, 'phone' => $phone,
            'email' => strtolower($code).'@example.test', 'password' => 'secret123',
        ])->fresh(); // is_active comes from the column default
    }

    private function customer(string $username, string $phone, ?Agent $agent = null): AppAccount
    {
        $a = AppAccount::query()->create([
            'phone' => $phone, 'username' => $username, 'exchange_number' => 'EX-'.$username,
            'password' => 'secret123', 'agent_id' => $agent?->id,
        ]);
        License::query()->create([
            'app_account_id' => $a->id, 'key_hash' => hash('sha256', $username),
            'max_activations' => 1, 'expires_at' => now()->addDays(30),
        ]);

        return $a;
    }

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_agents_list_searches_every_field_and_dates(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 1));
        $this->agent('Hargeisa Office', 'HGA', '252630000001');
        $this->travelTo(now()->setDate(2026, 11, 20));
        $this->agent('Burao Team', 'BUR', '252630000002')->update(['is_active' => false]);

        $get = fn (array $q) => $this->actingAs($this->admin())->get(route('portal.agents.index', $q))->assertOk();
        $get(['q' => 'hargeisa'])->assertSee('Hargeisa Office')->assertDontSee('Burao Team');
        $get(['q' => 'BUR'])->assertSee('Burao Team')->assertDontSee('Hargeisa Office');
        $get(['q' => '0000002'])->assertSee('Burao Team')->assertDontSee('Hargeisa Office');
        $get(['q' => 'hga@example'])->assertSee('Hargeisa Office')->assertDontSee('Burao Team');
        $get(['q' => 'disabled'])->assertSee('Burao Team')->assertDontSee('Hargeisa Office');
        $get(['q' => '20/11/2026'])->assertSee('Burao Team')->assertDontSee('Hargeisa Office');
        $get(['from' => '2026-09-25', 'to' => '2026-10-05'])->assertSee('Hargeisa Office')->assertDontSee('Burao Team');
        $get(['q' => 'nobody'])->assertSee('Nothing matches your search');
    }

    /** @return array{0: Agent, 1: Agent} two agents: mustaqbal + adeege are Mine's, mustaqbal2 is Other's */
    private function twoAgents(): array
    {
        $mine = $this->agent('Mine', 'MIN', '252630000011');
        $other = $this->agent('Other', 'OTH', '252630000012');
        $this->customer('mustaqbal', '252634111111', $mine);
        $this->customer('adeege', '252634222222', $mine);
        $this->customer('mustaqbal2', '252634333333', $other);

        return [$mine, $other];
    }

    public function test_agent_page_searches_only_that_agents_customers(): void
    {
        [$mine] = $this->twoAgents();
        $this->actingAs($this->admin())->get(route('portal.agents.show', [$mine, 'q' => 'mustaq']))
            ->assertOk()->assertSee('EX-mustaqbal<', false)->assertDontSee('EX-adeege')->assertDontSee('EX-mustaqbal2');
    }

    public function test_agent_portal_searches_only_their_own_customers(): void
    {
        [$mine] = $this->twoAgents();
        $this->actingAs($mine, 'agent')->get(route('agent.customers.index', ['q' => '222222']))
            ->assertOk()->assertSee('EX-adeege')->assertDontSee('EX-mustaqbal');
        $this->actingAs($mine, 'agent')->get(route('agent.customers.index', ['q' => 'mustaqbal2']))
            ->assertOk()->assertSee('Nothing matches your search');
    }

    public function test_device_events_search_text_type_amount_and_dates(): void
    {
        $account = $this->customer('mustaqbal', '252634111111');
        $device = DeviceStatus::query()->create(['app_account_id' => $account->id, 'device_id' => 'dev-1', 'last_seen_at' => now()]);
        $event = fn (string $id, string $type, ?float $amount, ?string $message, string $at) => DeviceEvent::query()->create([
            'app_account_id' => $account->id, 'device_id' => 'dev-1', 'client_event_id' => $id, 'type' => $type,
            'amount' => $amount, 'message' => $message, 'occurred_at' => $at, 'received_at' => $at,
        ]);
        $event('e1', 'transfer', 12.5, 'sent to NUUNE BABY CENTER', '2026-11-25 10:00:00');
        $event('e2', 'error', null, 'ER0528 Some issues happened', '2026-11-26 09:00:00');
        $event('e3', 'monitor_start', null, null, '2026-11-20 08:00:00');

        $get = fn (array $q) => $this->actingAs($this->admin())->get(route('portal.devices.show', [$device, ...$q]))->assertOk();
        $get(['q' => 'nuune'])->assertSee('NUUNE')->assertDontSee('ER0528');
        $get(['q' => 'ER0528'])->assertSee('ER0528')->assertDontSee('NUUNE');
        $get(['q' => 'monitor started'])->assertSee('Monitor started')->assertDontSee('NUUNE');
        $get(['q' => '$12.50'])->assertSee('NUUNE')->assertDontSee('ER0528');
        $get(['q' => '26/11/2026'])->assertSee('ER0528')->assertDontSee('NUUNE');
        $get(['from' => '2026-11-25', 'to' => '2026-11-25'])->assertSee('NUUNE')->assertDontSee('ER0528')->assertDontSee('Monitor started');
    }

    public function test_every_other_table_has_a_search_bar(): void
    {
        $agent = $this->agent('Mine', 'MIN', '252630000011');
        $account = $this->customer('mustaqbal', '252634111111', $agent);
        DeviceStatus::query()->create(['app_account_id' => $account->id, 'device_id' => 'dev-1', 'last_seen_at' => now()]);
        \App\Models\AppUsageMonthly::query()->create([
            'app_account_id' => $account->id, 'device_id' => 'dev-1', 'period' => '2026-11',
            'days_active' => 3, 'transfer_count' => 4, 'transfer_sum' => 12.5, 'last_synced_at' => now(),
        ]);

        $admin = $this->admin();
        $pages = [
            route('portal.dashboard') => ['tbl-expiring', 'tbl-top-agents'],
            route('portal.devices.index') => ['tbl-devices'],
            route('portal.ussd-flows.index') => ['tbl-ussd-flows'],
            route('portal.app-updates.index') => ['tbl-releases', 'tbl-update-customers', 'tbl-app-versions'],
            route('portal.customers.show', $account) => ['tbl-usage'],
        ];
        foreach ($pages as $url => $tables) {
            $html = $this->actingAs($admin)->get($url)->assertOk()->getContent();
            foreach ($tables as $id) {
                $this->assertStringContainsString('data-target="'.$id.'"', $html, "$url: search bar for $id");
                $this->assertStringContainsString('<table id="'.$id.'"', $html, "$url: table $id");
            }
        }

        $html = $this->actingAs($agent, 'agent')->get(route('agent.dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('data-target="tbl-recent-customers"', $html);
        $this->assertStringContainsString('data-target="tbl-follow-up"', $html);
    }
}
