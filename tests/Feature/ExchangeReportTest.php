<?php

namespace Tests\Feature;

use App\Models\AppAccount;
use App\Models\DeviceStatus;
use App\Models\ExchangeAttempt;
use App\Models\ExchangeJob;
use App\Models\User;
use App\Services\ExchangeReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExchangeReportTest extends TestCase
{
    use RefreshDatabase;

    private AppAccount $a;

    private AppAccount $b;

    protected function setUp(): void
    {
        parent::setUp();
        // Wednesday 24 Dec 2026, 10:00 in Somalia.
        $this->travelTo(CarbonImmutable::parse('2026-12-24 07:00:00', 'UTC'));
        $this->a = AppAccount::query()->create(['phone' => '252634000001', 'username' => 'Alpha', 'password' => 'secret123']);
        $this->b = AppAccount::query()->create(['phone' => '252634000002', 'username' => 'Bravo', 'password' => 'secret123']);
        foreach ([$this->a, $this->b] as $acc) {
            DeviceStatus::query()->create([
                'app_account_id' => $acc->id, 'device_id' => 'main-'.$acc->id, 'exchange_role' => 'main',
                'chances_limit' => 5, 'chances_left' => 2, 'last_balance' => '120.50', 'last_balance_at' => now(),
                'monitor_running' => true, 'last_seen_at' => now(),
            ]);
        }
    }

    private function attempt(AppAccount $acc, string $utc, string $usd, string $status = 'success', string $message = ''): void
    {
        static $n = 0;
        ExchangeAttempt::query()->create([
            'app_account_id' => $acc->id, 'device_id' => 'main-'.$acc->id, 'client_attempt_id' => 'c'.(++$n),
            'usd' => $usd, 'slsh' => (string) ((int) round((float) $usd * 11500)), 'status' => $status, 'source' => 'sms',
            'message' => $message, 'attempted_at' => CarbonImmutable::parse($utc, 'UTC'), 'received_at' => now(),
        ]);
    }

    public function test_days_are_somali_days_and_money_counts_successes_only(): void
    {
        // 22:30 UTC on the 23rd is already the 24th in Somalia.
        $this->attempt($this->a, '2026-12-23 22:30:00', '10');
        $this->attempt($this->a, '2026-12-23 20:00:00', '5');
        $this->attempt($this->a, '2026-12-24 06:00:00', '7', 'failed');
        $this->attempt($this->a, '2026-12-24 06:10:00', '8', 'unconfirmed');

        $r = new ExchangeReport('2026-12-23', '2026-12-24', 'day', $this->a->id);
        $rows = $r->rows();

        $this->assertSame(['2026-12-24', '2026-12-23'], $rows->pluck('period')->all());
        $this->assertSame(3, $rows[0]['attempts']);
        $this->assertSame(1, $rows[0]['success']);
        $this->assertSame(1, $rows[0]['failed']);
        $this->assertSame(1, $rows[0]['unconfirmed']);
        $this->assertSame(10.0, $rows[0]['usd']);
        $this->assertSame(11500, $rows[0]['rate']);
        $this->assertSame(15.0, $r->totals()['usd']);
    }

    public function test_weeks_start_on_saturday_and_months_group(): void
    {
        $this->attempt($this->a, '2026-12-19 08:00:00', '1'); // Saturday
        $this->attempt($this->a, '2026-12-24 08:00:00', '2'); // Thursday, same week
        $this->attempt($this->a, '2026-12-18 08:00:00', '4'); // Friday, week before

        $week = (new ExchangeReport('2026-12-01', '2026-12-24', 'week', $this->a->id))->rows();
        $this->assertSame(['2026-12-19', '2026-12-12'], $week->pluck('period')->all());
        $this->assertSame(3.0, $week[0]['usd']);

        $month = (new ExchangeReport('2026-12-01', '2026-12-24', 'month', $this->a->id))->rows();
        $this->assertSame(['2026-12'], $month->pluck('period')->all());
        $this->assertSame(7.0, $month[0]['usd']);
    }

    public function test_bad_input_falls_back_and_range_is_capped(): void
    {
        $r = new ExchangeReport('nonsense', '2026-02-30', 'year');
        $this->assertSame('2026-12-24', $r->to->toDateString());
        $this->assertSame('2026-11-25', $r->from->toDateString());
        $this->assertSame('day', $r->group);

        $swapped = new ExchangeReport('2026-12-24', '2026-12-01');
        $this->assertSame('2026-12-01', $swapped->from->toDateString());

        $long = new ExchangeReport('2020-01-01', '2026-12-24');
        $this->assertSame(ExchangeReport::MAX_DAYS - 1, (int) $long->from->diffInDays($long->to));
    }

    public function test_portal_pages_filter_by_customer(): void
    {
        $admin = User::factory()->create();
        $this->attempt($this->a, '2026-12-24 06:00:00', '10');
        $this->attempt($this->b, '2026-12-24 06:00:00', '99');
        ExchangeJob::query()->create([
            'app_account_id' => $this->b->id, 'main_device_id' => 'main-'.$this->b->id, 'client_id' => 'j1',
            'usd' => '3', 'slsh' => '34500', 'rate' => '11500', 'exchanger' => '355144', 'status' => 'pending',
        ]);

        $this->actingAs($admin)->get('/portal/exchange')->assertOk()
            ->assertSee('$241.00')   // both main wallets
            ->assertSee('$109.00')   // exchanged today
            ->assertSee('Waiting for a helper');

        $this->actingAs($admin)->get('/portal/exchange?customer='.$this->a->id)->assertOk()
            ->assertSee('$120.50')
            ->assertDontSee('$109.00')
            ->assertSee('$10.00');

        $this->actingAs($admin)->get('/portal/exchange/report?customer='.$this->b->id)->assertOk()
            ->assertSee('$99.00')
            ->assertDontSee('$10.00')
            ->assertSee('Outstanding helper requests');

        // Unknown customer id = all customers.
        $this->actingAs($admin)->get('/portal/exchange/report?customer=999999')->assertOk()->assertSee('$109.00');
    }

    public function test_csv_exports(): void
    {
        $admin = User::factory()->create();
        $this->attempt($this->a, '2026-12-24 06:00:00', '10', 'success', '=HYPERLINK("x")');
        $this->attempt($this->a, '2026-12-24 06:05:00', '2', 'insufficient');

        $res = $this->actingAs($admin)->get('/portal/exchange/report.csv?kind=transactions&from=2026-12-24&to=2026-12-24');
        $res->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lines = array_map('str_getcsv', array_filter(explode("\n", substr($csv, 3))));
        $this->assertSame('Reference', $lines[0][0]);
        $this->assertCount(3, $lines);
        $this->assertSame('2026-12-24 09:00:00', $lines[1][1]); // EAT
        $this->assertSame('11500', $lines[1][6]);
        $this->assertSame("'=HYPERLINK(\"x\")", $lines[1][10]);
        $this->assertSame('Not enough shillings', $lines[2][7]);

        $sum = $this->actingAs($admin)->get('/portal/exchange/report.csv?from=2026-12-24&to=2026-12-24')->streamedContent();
        $rows = array_map('str_getcsv', array_filter(explode("\n", substr($sum, 3))));
        $this->assertSame(['2026-12-24', 'Alpha', '2', '1', '1', '0', '0', '10.00', '115000', '11500'], $rows[1]);
        $this->assertSame('Total', end($rows)[0]);
    }

    public function test_guests_cannot_see_reports(): void
    {
        $this->get('/portal/exchange/report')->assertRedirect();
        $this->get('/portal/exchange/report.csv')->assertRedirect();
    }
}
