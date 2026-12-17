<?php

namespace App\Services;

use App\Models\AppAccount;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Customer list search (Portal → Customers, an agent's customers, the agent portal).
 *
 * Text search covers username, exchange #, phone (any spacing), name, agent name/code, license
 * label, customer ID and dates (created day/month or the license end). Filters: license status
 * of the newest license, agent, a created/expiry date range, and sort.
 */
class CustomerSearch
{
    public const STATUSES = ['active', 'expiring', 'expired', 'revoked', 'none'];

    private const DATE_FIELDS = ['created', 'expires'];

    private const SORTS = ['newest', 'oldest', 'expiry', 'name'];

    /** @return array{q:string,status:string,agent:string,date_field:string,from:string,to:string,sort:string} */
    public function filters(Request $request): array
    {
        $pick = fn (string $key, array $allowed, string $default) => in_array($request->query($key), $allowed, true) ? (string) $request->query($key) : $default;
        $agent = (string) $request->query('agent', '');

        return [
            'q' => self::searchText($request),
            'status' => $pick('status', self::STATUSES, ''),
            'agent' => $agent === 'none' || ctype_digit($agent) ? $agent : '',
            'date_field' => $pick('date_field', self::DATE_FIELDS, 'created'),
            'from' => self::dateParam($request, 'from'),
            'to' => self::dateParam($request, 'to'),
            'sort' => $pick('sort', self::SORTS, 'newest'),
        ];
    }

    public function isFiltering(array $f): bool
    {
        return $f['q'] !== '' || $f['status'] !== '' || $f['agent'] !== '' || $f['from'] !== '' || $f['to'] !== '';
    }

    /** How many customers each status chip would list with the other filters as they are. */
    public function statusCounts(array $f, ?int $agentId = null): array
    {
        $counts = ['all' => $this->query([...$f, 'status' => ''], $agentId)->count()];
        foreach (self::STATUSES as $status) {
            $counts[$status] = $this->query([...$f, 'status' => $status], $agentId)->count();
        }

        return $counts;
    }

    /** Search box text from the query string, trimmed and capped. */
    public static function searchText(Request $request): string
    {
        return trim(mb_substr((string) $request->query('q', ''), 0, 100));
    }

    /** A Y-m-d query parameter, or '' when missing / malformed. */
    public static function dateParam(Request $request, string $key): string
    {
        $v = (string) $request->query($key, '');

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) !== false ? $v : '';
    }

    /** `%term%` for LIKE, with % and _ taken literally. */
    public static function like(string $q): string
    {
        return '%'.addcslashes($q, '%_\\').'%';
    }

    /** Applies From / To (Y-m-d, whole days) to [column]. */
    public static function dateRange($query, string $column, string $from, string $to): void
    {
        if ($from !== '') {
            $query->where($column, '>=', Carbon::parse($from)->startOfDay());
        }
        if ($to !== '') {
            $query->where($column, '<=', Carbon::parse($to)->endOfDay());
        }
    }

    /** Customers matching [f]; only [agentId]'s when given. The newest license is the one that counts. */
    public function query(array $f, ?int $agentId = null): Builder
    {
        $latest = fn ($q) => $q->whereRaw('licenses.id = (select max(l2.id) from licenses l2 where l2.app_account_id = licenses.app_account_id)');
        $now = now();
        $query = AppAccount::query();
        if ($agentId !== null) {
            $query->where('agent_id', $agentId);
        }

        if ($f['q'] !== '') {
            $like = self::like($f['q']);
            $digits = AppAccount::normalizePhone($f['q']);
            $day = self::parseSearchDate($f['q']);
            $query->where(function ($w) use ($like, $digits, $day, $f, $latest) {
                foreach (['username', 'exchange_number', 'phone', 'name'] as $col) {
                    $w->orWhere($col, 'like', $like);
                }
                if ($digits !== '' && strlen($digits) >= 3) {
                    $w->orWhere('phone', 'like', '%'.$digits.'%');
                }
                if (ctype_digit($f['q'])) {
                    $w->orWhere('app_accounts.id', (int) $f['q']);
                }
                $w->orWhereHas('agent', fn ($a) => $a->where('name', 'like', $like)->orWhere('code', 'like', $like));
                $w->orWhereHas('licenses', fn ($l) => $l->where('label', 'like', $like));
                if ($day !== null) {
                    [$start, $end] = $day;
                    $w->orWhereBetween('app_accounts.created_at', [$start, $end]);
                    $w->orWhereHas('licenses', fn ($l) => $latest($l)->whereBetween('expires_at', [$start, $end]));
                }
            });
        }

        match ($f['status']) {
            'active' => $query->whereHas('licenses', fn ($l) => $latest($l)->whereNull('revoked_at')
                ->where(fn ($e) => $e->whereNull('expires_at')->orWhere('expires_at', '>', $now))),
            'expiring' => $query->whereHas('licenses', fn ($l) => $latest($l)->whereNull('revoked_at')
                ->whereBetween('expires_at', [$now, $now->copy()->addDays(7)])),
            'expired' => $query->whereHas('licenses', fn ($l) => $latest($l)->whereNull('revoked_at')
                ->whereNotNull('expires_at')->where('expires_at', '<=', $now)),
            'revoked' => $query->whereHas('licenses', fn ($l) => $latest($l)->whereNotNull('revoked_at')),
            'none' => $query->doesntHave('licenses'),
            default => null,
        };

        if ($f['agent'] === 'none') {
            $query->whereNull('agent_id');
        } elseif ($f['agent'] !== '') {
            $query->where('agent_id', (int) $f['agent']);
        }

        if ($f['from'] !== '' || $f['to'] !== '') {
            if ($f['date_field'] === 'expires') {
                $query->whereHas('licenses', fn ($l) => self::dateRange($latest($l), 'expires_at', $f['from'], $f['to']));
            } else {
                self::dateRange($query, 'app_accounts.created_at', $f['from'], $f['to']);
            }
        }

        $expirySub = '(select l3.expires_at from licenses l3 where l3.app_account_id = app_accounts.id order by l3.id desc limit 1)';
        match ($f['sort']) {
            'oldest' => $query->orderBy('app_accounts.id'),
            'name' => $query->orderByRaw('lower(coalesce(username, phone))')->orderByDesc('app_accounts.id'),
            'expiry' => $query->orderByRaw("case when {$expirySub} is null then 1 else 0 end")
                ->orderByRaw($expirySub)->orderByDesc('app_accounts.id'),
            default => $query->orderByDesc('app_accounts.id'),
        };

        return $query;
    }

    /**
     * A date typed in the search box: 2026-11-25, 25/11/2026, 25-11-2026, 2026-11 or 11/2026.
     * Returns the [start, end] of that day (or month), else null.
     */
    public static function parseSearchDate(string $q): ?array
    {
        $q = trim($q);
        $formats = ['Y-m-d' => 'day', 'Y-n-j' => 'day', 'd/m/Y' => 'day', 'j/n/Y' => 'day', 'd-m-Y' => 'day', 'j-n-Y' => 'day',
            'd.m.Y' => 'day', 'Y-m' => 'month', 'm/Y' => 'month', 'n/Y' => 'month'];
        foreach ($formats as $format => $span) {
            $d = \DateTimeImmutable::createFromFormat('!'.$format, $q);
            if ($d !== false && $d->format($format) === $q) {
                $c = Carbon::instance($d);

                return $span === 'day'
                    ? [$c->copy()->startOfDay(), $c->copy()->endOfDay()]
                    : [$c->copy()->startOfMonth(), $c->copy()->endOfMonth()];
            }
        }

        return null;
    }
}
