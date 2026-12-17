<?php

namespace App\Services;

use App\Models\DeviceStatus;
use App\Models\ExchangeJob;
use Illuminate\Support\Collection;

/**
 * The phones of one account doing *277* work: who is online, how many chances are left, and what
 * needs attention. Read by the portal, sent to the main phone, and used to share jobs fairly.
 */
class ExchangeFleet
{
    /** A helper polls every few seconds; this long without a word → not available right now. */
    public const ACTIVE_SECONDS = 90;

    /** A job waiting this long for a helper is worth an alert. */
    public const WAITING_ALERT_MINUTES = 10;

    /** @return Collection<int, DeviceStatus> */
    public function phones(int $accountId): Collection
    {
        return DeviceStatus::query()
            ->where('app_account_id', $accountId)
            ->whereNotNull('exchange_role')
            ->orderByDesc('last_seen_at')
            ->get();
    }

    /** Monitor on and reporting (3-minute heartbeat): counts as a working phone. */
    public function isWorking(DeviceStatus $p): bool
    {
        return $p->monitor_running && $p->state() === 'online';
    }

    /** Asking for jobs right now (fair sharing): a helper with no chances left stops asking. */
    public function isActive(DeviceStatus $p): bool
    {
        return $p->monitor_running
            && $p->last_seen_at !== null
            && $p->last_seen_at->gt(now()->subSeconds(self::ACTIVE_SECONDS));
    }

    /** Sent to the main phone with every heartbeat. */
    public function summary(int $accountId): array
    {
        $phones = $this->phones($accountId);
        $helpers = $phones->where('exchange_role', 'helper');
        $activeHelpers = $helpers->filter(fn (DeviceStatus $p) => $this->isWorking($p));

        return [
            'helpers' => $helpers->count(),
            'helpers_online' => $activeHelpers->count(),
            'helper_chances_left' => (int) $activeHelpers->sum('chances_left'),
            'chances_left' => (int) $phones->filter(fn ($p) => $this->isWorking($p) || $p->exchange_role === 'main')
                ->sum('chances_left'),
            'waiting_jobs' => ExchangeJob::query()->where('app_account_id', $accountId)->where('status', 'pending')->count(),
            'alerts' => $this->alerts($accountId, $phones),
        ];
    }

    /**
     * Things the owner should act on. Each has a stable key so the phone notifies once per problem.
     *
     * @return list<array{key: string, text: string}>
     */
    public function alerts(int $accountId, ?Collection $phones = null): array
    {
        $phones ??= $this->phones($accountId);
        $alerts = [];

        $pending = ExchangeJob::query()->where('app_account_id', $accountId)->where('status', 'pending');
        $oldest = (clone $pending)->oldest('id')->first();
        if ($oldest !== null && $oldest->created_at->lt(now()->subMinutes(self::WAITING_ALERT_MINUTES))) {
            $n = $pending->count();
            $alerts[] = [
                'key' => 'waiting:'.$oldest->id,
                'text' => "{$n} deposit(s) waiting more than ".self::WAITING_ALERT_MINUTES.' min for a helper phone.',
            ];
        }

        $helpers = $phones->where('exchange_role', 'helper');
        $usable = $helpers->filter(fn ($p) => $this->isWorking($p) && (int) $p->chances_left > 0);
        if ($oldest !== null && $usable->isEmpty()) {
            $alerts[] = [
                'key' => 'no-chances:'.now()->toDateString(),
                'text' => $helpers->isEmpty()
                    ? 'No helper phone yet — waiting deposits need one (set a phone to Helper).'
                    : 'All helper phones used today\'s *277* chances or are offline — add a SIM or wait for tomorrow.',
            ];
        }

        foreach ($helpers as $p) {
            $seen = $p->last_seen_at;
            if ($seen !== null && $seen->lt(now()->subMinutes(DeviceStatus::OFFLINE_AFTER_MINUTES))
                && $seen->gt(now()->subDay())) {
                $alerts[] = [
                    'key' => 'offline:'.$p->device_id.':'.$seen->getTimestamp(),
                    'text' => 'Helper •••'.substr($p->device_id, -4).' offline since '.$seen->format('H:i').'.',
                ];
            }
        }

        return $alerts;
    }

    /**
     * Fair sharing: while a job is fresh, leave it for an online helper with more chances left
     * (and enough shillings). After [$graceSeconds] any helper may take it — no job waits forever.
     */
    public function anotherHelperShouldTake(int $accountId, string $deviceId, int $myChancesLeft, ExchangeJob $job, int $graceSeconds = 20): bool
    {
        if ($job->created_at->lt(now()->subSeconds($graceSeconds))) {
            return false;
        }

        return $this->phones($accountId)
            ->where('exchange_role', 'helper')
            ->reject(fn ($p) => $p->device_id === $deviceId)
            ->contains(fn (DeviceStatus $p) => $this->isActive($p)
                && (int) $p->chances_left > $myChancesLeft
                && ($p->slsh_balance === null || (float) $p->slsh_balance >= (float) $job->slsh));
    }
}
