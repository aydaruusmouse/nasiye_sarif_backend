<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\AppAccount;
use App\Models\License;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSearchTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $username, string $phone, array $over = [], ?array $license = []): AppAccount
    {
        $account = AppAccount::query()->create([
            'phone' => $phone,
            'username' => $username,
            'exchange_number' => 'EX-'.$username,
            'password' => 'secret123',
            ...$over,
        ]);
        if ($license !== null) {
            License::query()->create([
                'app_account_id' => $account->id,
                'key_hash' => hash('sha256', $username),
                'max_activations' => 1,
                'expires_at' => now()->addDays(60),
                ...$license,
            ]);
        }

        return $account;
    }

    /** Usernames listed for [query]. */
    private function listed(array $query): array
    {
        $html = $this->actingAs(User::factory()->create())
            ->get(route('portal.customers.index', $query))
            ->assertOk()
            ->getContent();
        preg_match_all('/<div class="cust-name">(.*?)<\/div>/s', $html, $m);

        return array_map(fn ($v) => strip_tags($v), $m[1]);
    }

    public function test_search_matches_every_field(): void
    {
        $agent = Agent::query()->create(['name' => 'Hargeisa Agent', 'code' => 'HGA', 'phone' => '252630000001', 'email' => 'hga@example.test', 'password' => 'secret123']);
        $this->customer('mustaqbal', '252634111111', ['name' => 'Mustaqbal Money', 'agent_id' => $agent->id]);
        $this->customer('adeege', '252634222222', [], ['label' => 'branch two']);
        $this->customer('cabdicawl', '252634333333');

        $this->assertSame(['mustaqbal'], $this->listed(['q' => 'MUSTAQ']));       // username, any case
        $this->assertSame(['adeege'], $this->listed(['q' => 'EX-adeege']));       // exchange #
        $this->assertSame(['cabdicawl'], $this->listed(['q' => '333333']));        // phone
        $this->assertSame(['cabdicawl'], $this->listed(['q' => '+252 634 333333'])); // phone, typed with spaces
        $this->assertSame(['mustaqbal'], $this->listed(['q' => 'Money']));         // name
        $this->assertSame(['mustaqbal'], $this->listed(['q' => 'HGA']));           // agent code
        $this->assertSame(['adeege'], $this->listed(['q' => 'branch']));           // license label
        $this->assertSame([], $this->listed(['q' => 'nobody']));
    }

    public function test_search_by_date_finds_created_or_expiry_day(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 5));
        $this->customer('old', '252634000001', [], ['expires_at' => now()->setDate(2026, 12, 20)]);
        $this->travelTo(now()->setDate(2026, 11, 25));
        $this->customer('new', '252634000002', [], ['expires_at' => now()->setDate(2027, 2, 25)]);

        $this->assertSame(['old'], $this->listed(['q' => '05/10/2026']));
        $this->assertSame(['old'], $this->listed(['q' => '2026-12-20']));  // expiry day
        $this->assertSame(['new'], $this->listed(['q' => '25/11/2026']));
        $this->assertSame(['new'], $this->listed(['q' => '2026-11']));     // a month
    }

    public function test_status_agent_date_range_and_sort_filters(): void
    {
        $agent = Agent::query()->create(['name' => 'A', 'code' => 'A1', 'phone' => '252630000002', 'email' => 'a1@example.test', 'password' => 'secret123']);
        $this->customer('active', '252634000011', ['agent_id' => $agent->id]);
        $this->customer('soon', '252634000012', [], ['expires_at' => now()->addDays(3)]);
        $this->customer('ended', '252634000013', [], ['expires_at' => now()->subDay()]);
        $this->customer('revoked', '252634000014', [], ['revoked_at' => now()]);
        $this->customer('nolicense', '252634000015', [], null);

        $this->assertEqualsCanonicalizing(['active', 'soon'], $this->listed(['status' => 'active']));
        $this->assertSame(['soon'], $this->listed(['status' => 'expiring']));
        $this->assertSame(['ended'], $this->listed(['status' => 'expired']));
        $this->assertSame(['revoked'], $this->listed(['status' => 'revoked']));
        $this->assertSame(['nolicense'], $this->listed(['status' => 'none']));
        $this->assertSame(['active'], $this->listed(['agent' => (string) $agent->id]));

        $this->assertSame(['soon'], $this->listed([
            'date_field' => 'expires', 'from' => now()->format('Y-m-d'), 'to' => now()->addDays(10)->format('Y-m-d'),
        ]));
        $this->assertSame(['ended', 'soon', 'revoked', 'active', 'nolicense'], $this->listed(['sort' => 'expiry']));
        $this->assertSame([], $this->listed(['date_field' => 'created', 'from' => now()->addDay()->format('Y-m-d')]));
    }

    public function test_bad_filter_values_are_ignored_and_search_is_escaped(): void
    {
        $this->customer('alpha', '252634000021');
        $this->assertSame(['alpha'], $this->listed(['status' => 'bogus', 'sort' => 'drop table', 'from' => 'yesterday']));
        $this->assertSame([], $this->listed(['q' => '%']));
        $html = $this->actingAs(User::factory()->create())
            ->get(route('portal.customers.index', ['q' => '<script>alert(1)</script>']))->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }
}
