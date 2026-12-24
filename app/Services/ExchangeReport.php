<?php

namespace App\Services;

use App\Models\ExchangeAttempt;
use App\Models\ExchangeJob;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * *277* totals over a date range, by day, week or month (portal Reports page and its CSV files).
 * Days are Somali days (EAT), the same days the phones count their chances in.
 */
class ExchangeReport
{
    public const TZ = 'Africa/Mogadishu';

    public const GROUPS = ['day', 'week', 'month'];

    /** Longest range one report covers. */
    public const MAX_DAYS = 366;

    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    public readonly string $group;

    public readonly ?int $accountId;

    /** Bad or missing input falls back to the last 30 days by day, never an error. */
    public function __construct(?string $from = null, ?string $to = null, ?string $group = null, ?int $accountId = null)
    {
        $today = CarbonImmutable::now(self::TZ)->startOfDay();
        $t = self::parseDay($to) ?? $today;
        $f = self::parseDay($from) ?? $t->subDays(29);
        if ($f->gt($t)) {
            [$f, $t] = [$t, $f];
        }
        if ($f->diffInDays($t) >= self::MAX_DAYS) {
            $f = $t->subDays(self::MAX_DAYS - 1);
        }
        $this->from = $f;
        $this->to = $t;
        $this->group = in_array($group, self::GROUPS, true) ? $group : 'day';
        $this->accountId = $accountId;
    }

    private static function parseDay(?string $s): ?CarbonImmutable
    {
        if ($s === null || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
            return null;
        }
        $d = CarbonImmutable::createFromFormat('!Y-m-d', $s, self::TZ);

        return $d !== false && $d->format('Y-m-d') === $s ? $d : null;
    }

    /** Attempts in the range, oldest first. */
    public function attempts(): Builder
    {
        return ExchangeAttempt::query()
            ->with('appAccount')
            ->where('attempted_at', '>=', $this->from->utc())
            ->where('attempted_at', '<', $this->to->addDay()->utc())
            ->when($this->accountId !== null, fn (Builder $q) => $q->where('app_account_id', $this->accountId))
            ->orderBy('attempted_at')
            ->orderBy('id');
    }

    /** The period an attempt falls in: 2026-12-24, week from Saturday 2026-12-19, or 2026-12. */
    public function periodOf(CarbonImmutable|\DateTimeInterface $at): string
    {
        $local = CarbonImmutable::instance($at)->setTimezone(self::TZ);

        return match ($this->group) {
            'week' => $local->startOfWeek(CarbonImmutable::SATURDAY)->format('Y-m-d'),
            'month' => $local->format('Y-m'),
            default => $local->format('Y-m-d'),
        };
    }

    public function periodLabel(string $period): string
    {
        return match ($this->group) {
            'week' => 'Week of '.CarbonImmutable::parse($period)->format('D d M Y'),
            'month' => CarbonImmutable::parse($period.'-01')->format('F Y'),
            default => CarbonImmutable::parse($period)->format('D d M Y'),
        };
    }

    /**
     * One row per period and customer, newest period first.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rows(): Collection
    {
        $all = $this->attempts()->get();

        return $all
            ->groupBy(fn (ExchangeAttempt $a) => $this->periodOf($a->attempted_at).'|'.$a->app_account_id)
            ->map(function (Collection $rows, string $key) {
                [$period] = explode('|', $key);

                return ['period' => $period, 'label' => $this->periodLabel($period), 'account' => $rows->first()->appAccount]
                    + self::totalsOf($rows);
            })
            ->sort(fn (array $a, array $b) => [$b['period'], $a['account']?->username ?? '']
                <=> [$a['period'], $b['account']?->username ?? ''])
            ->values();
    }

    /** Totals over the whole range. */
    public function totals(): array
    {
        return self::totalsOf($this->attempts()->get());
    }

    /** Hand-offs still waiting for, or being dialed by, a helper (now, whatever the range). */
    public function outstandingJobs(): int
    {
        return ExchangeJob::query()
            ->whereIn('status', ExchangeJob::OPEN)
            ->when($this->accountId !== null, fn (Builder $q) => $q->where('app_account_id', $this->accountId))
            ->count();
    }

    /**
     * Counts and sums of some attempts. Dollars and shillings count successes only; "failed" includes
     * "not enough shillings"; "unconfirmed" means the money may have moved and needs checking.
     *
     * @param  Collection<int, ExchangeAttempt>  $rows
     */
    public static function totalsOf(Collection $rows): array
    {
        $ok = $rows->where('status', 'success');
        $usd = round($ok->sum(fn ($a) => (float) $a->usd), 2);
        $slsh = $ok->sum(fn ($a) => (float) $a->slsh);

        return [
            'attempts' => $rows->count(),
            'success' => $ok->count(),
            'failed' => $rows->whereIn('status', ['failed', 'insufficient'])->count(),
            'unconfirmed' => $rows->where('status', 'unconfirmed')->count(),
            'limit' => $rows->where('status', 'limit')->count(),
            'usd' => $usd,
            'slsh' => $slsh,
            'rate' => $usd > 0 ? (int) round($slsh / $usd) : null,
        ];
    }

    /** Shillings for one dollar on one attempt, or null for a zero amount. */
    public static function rateOf(ExchangeAttempt $a): ?int
    {
        return (float) $a->usd > 0 ? (int) round((float) $a->slsh / (float) $a->usd) : null;
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'success' => 'Success',
            'failed' => 'Failed',
            'insufficient' => 'Not enough shillings',
            'unconfirmed' => 'Unconfirmed',
            'limit' => 'Daily limit',
            default => ucfirst($status),
        };
    }
}
