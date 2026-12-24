<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AppAccount;
use App\Models\DeviceStatus;
use App\Models\ExchangeAttempt;
use App\Models\ExchangeJob;
use App\Services\ExchangeFleet;
use App\Services\ExchangeReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** "Exchange": Nasiye Sarif phones, chances left, alerts, daily totals, jobs and every *277* attempt. */
class ExchangeController extends Controller
{
    public function index(Request $request, ExchangeFleet $fleet): View
    {
        $accounts = $this->exchangeAccounts();
        $accountId = $this->accountFilter($request, $accounts);
        $mine = fn (Builder $q) => $q->when($accountId !== null, fn ($q) => $q->where('app_account_id', $accountId));

        $alerts = [];
        foreach ($accounts as $account) {
            if ($accountId !== null && $account->id !== $accountId) {
                continue;
            }
            foreach ($fleet->alerts($account->id) as $a) {
                $alerts[] = ['customer' => $account->username ?: $account->phone, 'text' => $a['text']];
            }
        }

        // Last 14 days per customer: attempts, successes, dollars in, shillings out.
        $daily = (new ExchangeReport(
            CarbonImmutable::now(ExchangeReport::TZ)->subDays(13)->toDateString(), null, 'day', $accountId,
        ))->rows();

        $phones = DeviceStatus::query()->with('appAccount')->whereNotNull('exchange_role')->tap($mine)
            ->orderBy('app_account_id')->orderByDesc('last_seen_at')->get();

        return view('portal.exchange.index', [
            'accounts' => $accounts,
            'accountId' => $accountId,
            'phones' => $phones,
            'fleet' => $fleet,
            'alerts' => $alerts,
            'daily' => $daily,
            'tiles' => $this->tiles($phones, $fleet, $accountId),
            'jobs' => ExchangeJob::query()->with('appAccount')->tap($mine)->latest('id')->limit(200)->get(),
            'attempts' => ExchangeAttempt::query()->with('appAccount')->tap($mine)->latest('attempted_at')->limit(300)->get(),
            'openJobs' => ExchangeJob::query()->whereIn('status', ExchangeJob::OPEN)->tap($mine)->count(),
        ]);
    }

    /** Reports: totals by day, week or month, for one customer or all. */
    public function report(Request $request): View
    {
        $accounts = $this->exchangeAccounts();
        $report = $this->reportFrom($request, $accounts);

        return view('portal.exchange.report', [
            'accounts' => $accounts,
            'report' => $report,
            'rows' => $report->rows(),
            'totals' => $report->totals(),
            'outstanding' => $report->outstandingJobs(),
            'query' => $this->reportQuery($report),
        ]);
    }

    /** The report as a CSV file: kind=summary (the table) or kind=transactions (every attempt). */
    public function export(Request $request): StreamedResponse
    {
        $report = $this->reportFrom($request, $this->exchangeAccounts());
        $kind = $request->query('kind') === 'transactions' ? 'transactions' : 'summary';
        $name = "exchange-{$kind}-{$report->from->toDateString()}-to-{$report->to->toDateString()}.csv";

        return response()->streamDownload(function () use ($report, $kind) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel reads the file as UTF-8
            $kind === 'transactions' ? $this->writeTransactions($out, $report) : $this->writeSummary($out, $report);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @param resource $out */
    private function writeSummary($out, ExchangeReport $report): void
    {
        fputcsv($out, ['Period', 'Customer', 'Attempts', 'Succeeded', 'Failed', 'Unconfirmed', 'Daily limit', 'Dollars exchanged', 'Shillings out', 'Average rate'], escape: '');
        $line = fn (string $period, string $customer, array $t) => fputcsv($out, [
            $period, self::cell($customer), $t['attempts'], $t['success'], $t['failed'], $t['unconfirmed'], $t['limit'],
            number_format($t['usd'], 2, '.', ''), number_format($t['slsh'], 0, '.', ''), $t['rate'] ?? '',
        ], escape: '');
        foreach ($report->rows() as $r) {
            $line($r['period'], $r['account']?->username ?? $r['account']?->phone ?? '', $r);
        }
        $line('Total', '', $report->totals());
    }

    /** @param resource $out */
    private function writeTransactions($out, ExchangeReport $report): void
    {
        fputcsv($out, ['Reference', 'Date and time (EAT)', 'Customer', 'Phone', 'Dollars', 'Shillings', 'Rate', 'Status', 'From', 'Job', 'Telesom reply'], escape: '');
        foreach ($report->attempts()->lazy(500) as $a) {
            fputcsv($out, [
                'EX-'.$a->id,
                $a->attempted_at->setTimezone(ExchangeReport::TZ)->format('Y-m-d H:i:s'),
                self::cell($a->appAccount?->username ?? $a->appAccount?->phone ?? ''),
                '•••'.substr($a->device_id, -4),
                number_format((float) $a->usd, 2, '.', ''),
                number_format((float) $a->slsh, 0, '.', ''),
                ExchangeReport::rateOf($a) ?? '',
                ExchangeReport::statusLabel($a->status),
                $a->source === 'job' ? 'Helper job' : 'Own deposit',
                $a->exchange_job_id ?? '',
                self::cell($a->message ?? ''),
            ], escape: '');
        }
    }

    /** Text from phones or customers must not run as a formula when the file is opened in Excel. */
    private static function cell(string $s): string
    {
        return preg_match('/^[=+\-@\t\r]/', $s) ? "'".$s : $s;
    }

    /** Dashboard tiles: money, chances, waiting work and today's result. */
    private function tiles(Collection $phones, ExchangeFleet $fleet, ?int $accountId): array
    {
        $mains = $phones->where('exchange_role', 'main')->whereNotNull('last_balance');
        $helpers = $phones->where('exchange_role', 'helper');
        $working = $phones->filter(fn (DeviceStatus $p) => $fleet->isWorking($p));
        $countable = $phones->filter(fn ($p) => $fleet->isWorking($p) || $p->exchange_role === 'main');
        $jobs = fn (string $status) => ExchangeJob::query()->where('status', $status)
            ->when($accountId !== null, fn ($q) => $q->where('app_account_id', $accountId))->count();
        $today = CarbonImmutable::now(ExchangeReport::TZ)->toDateString();

        return [
            'usd' => (float) $mains->sum(fn ($p) => (float) $p->last_balance),
            'usd_at' => $mains->min('last_balance_at'),
            'slsh' => (float) $helpers->whereNotNull('slsh_balance')->sum(fn ($p) => (float) $p->slsh_balance),
            'chances_left' => (int) $countable->sum('chances_left'),
            'chances_limit' => (int) $countable->sum('chances_limit'),
            'helpers' => $helpers->count(),
            'helpers_working' => $working->where('exchange_role', 'helper')->count(),
            'waiting' => $jobs('pending'),
            'dialing' => $jobs('claimed'),
            'today' => (new ExchangeReport($today, $today, 'day', $accountId))->totals(),
        ];
    }

    /** Customers that have at least one Nasiye Sarif phone. */
    private function exchangeAccounts(): Collection
    {
        return AppAccount::query()
            ->whereIn('id', DeviceStatus::query()->whereNotNull('exchange_role')->select('app_account_id'))
            ->orderBy('username')
            ->get();
    }

    private function accountFilter(Request $request, Collection $accounts): ?int
    {
        $id = (int) $request->query('customer');

        return $accounts->contains('id', $id) ? $id : null;
    }

    private function reportFrom(Request $request, Collection $accounts): ExchangeReport
    {
        return new ExchangeReport(
            (string) $request->query('from', ''),
            (string) $request->query('to', ''),
            (string) $request->query('group', ''),
            $this->accountFilter($request, $accounts),
        );
    }

    private function reportQuery(ExchangeReport $r): array
    {
        return array_filter([
            'from' => $r->from->toDateString(),
            'to' => $r->to->toDateString(),
            'group' => $r->group,
            'customer' => $r->accountId,
        ], fn ($v) => $v !== null);
    }
}
