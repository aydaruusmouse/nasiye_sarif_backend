<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\DecodesLicenseBearer;
use App\Http\Controllers\Controller;
use App\Models\AppAccount;
use App\Models\DeviceStatus;
use App\Models\ExchangeAttempt;
use App\Models\ExchangeJob;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Services\ExchangeFleet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Nasiye Sarif: links a main phone with its helper phones. When the main phone's SIM has used
 * today's *277* chances, it hands the deposit over here; a helper phone on the same account claims
 * it, dials *277* on its own SIM and reports back; the main phone reads the result.
 */
class ExchangeController extends Controller
{
    use DecodesLicenseBearer;

    /** Main phone hands a deposit over. Idempotent on client_id. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:128'],
            'client_id' => ['required', 'string', 'max:64'],
            'usd' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'slsh' => ['required', 'integer', 'gt:0'],
            'rate' => ['required', 'integer', 'gt:0'],
            // Empty when the flow has the exchanger written into its code (*277*355144*{AMOUNT}#):
            // the helper then dials its own copy of that flow.
            'exchanger' => ['nullable', 'string', 'regex:/^\+?\d{3,20}$/'],
            'tixraac' => ['nullable', 'string', 'max:64'],
        ]);
        $auth = $this->authorizeDevice($request, $data['device_id']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $job = ExchangeJob::query()->firstOrCreate(
            ['app_account_id' => $auth, 'client_id' => $data['client_id']],
            [
                'main_device_id' => $data['device_id'],
                'usd' => $data['usd'],
                'slsh' => $data['slsh'],
                'rate' => $data['rate'],
                // The account's exchange number (from registration) when the phone sent none.
                'exchanger' => $data['exchanger']
                    ?? preg_replace('/\D/', '', (string) AppAccount::query()->whereKey($auth)->value('exchange_number')),
                'tixraac' => $data['tixraac'] ?? null,
                'status' => 'pending',
            ],
        );

        return response()->json(['ok' => true, 'job' => $this->jobJson($job)]);
    }

    /** Main phone asks what happened to the jobs it handed over. */
    public function status(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:128'],
            'ids' => ['present', 'array', 'max:200'],
            'ids.*' => ['integer'],
        ]);
        $auth = $this->authorizeDevice($request, $data['device_id']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }
        ExchangeJob::expireStaleClaims($auth);

        $jobs = ExchangeJob::query()
            ->where('app_account_id', $auth)
            ->whereIn('id', $data['ids'])
            ->get()
            ->map(fn (ExchangeJob $j) => $this->jobJson($j))
            ->values();

        return response()->json(['ok' => true, 'jobs' => $jobs]);
    }

    /**
     * Helper phone takes the oldest waiting job of its account (never one it handed over itself)
     * that it can pay for. With wait=1 the request stays open up to config exchange.claim_wait_seconds until a
     * job arrives, so a hand-off reaches a helper in about a second.
     */
    public function claim(Request $request, ExchangeFleet $fleet): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:128'],
            'chances_left' => ['nullable', 'integer', 'min:0', 'max:999'],
            'chances_limit' => ['nullable', 'integer', 'min:0', 'max:999'],
            'sim_count' => ['nullable', 'integer', 'min:1', 'max:4'],
            // Shillings this helper can pay out (*200#); null = not known yet.
            'slsh_balance' => ['nullable', 'numeric', 'min:0'],
            'wait' => ['nullable', 'boolean'],
        ]);
        $auth = $this->authorizeDevice($request, $data['device_id']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }
        $this->rememberHelper($auth, $data);
        $chancesLeft = (int) ($data['chances_left'] ?? 1);
        $balance = isset($data['slsh_balance']) ? (float) $data['slsh_balance'] : null;
        $wait = ($data['wait'] ?? false) ? max(0, min(25, (int) config('exchange.claim_wait_seconds'))) : 0;
        $deadline = microtime(true) + $wait;

        do {
            $job = $this->claimOne($auth, $data['device_id'], $chancesLeft, $balance, $fleet);
            if ($job !== null) {
                return response()->json([
                    'ok' => true,
                    'job' => [
                        'id' => $job->id,
                        'usd' => $job->usd,
                        'slsh' => $job->slsh,
                        'exchanger' => $job->exchanger,
                    ],
                ]);
            }
            if (microtime(true) >= $deadline) {
                break;
            }
            sleep(1);
        } while (true);

        return response()->json(['ok' => true, 'job' => null]);
    }

    private function claimOne(int $auth, string $deviceId, int $chancesLeft, ?float $balance, ExchangeFleet $fleet): ?ExchangeJob
    {
        ExchangeJob::expireStaleClaims($auth);

        // Two helpers can ask at once: the conditional update lets exactly one of them win a job.
        for ($i = 0; $i < 5; $i++) {
            $job = ExchangeJob::query()
                ->where('app_account_id', $auth)
                ->where('status', 'pending')
                ->where('main_device_id', '!=', $deviceId)
                ->when($balance !== null, fn ($q) => $q->where('slsh', '<=', $balance))
                ->orderBy('id')
                ->first();
            if ($job === null || $fleet->anotherHelperShouldTake($auth, $deviceId, $chancesLeft, $job)) {
                return null;
            }
            $won = ExchangeJob::query()
                ->whereKey($job->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'claimed',
                    'helper_device_id' => $deviceId,
                    'claimed_at' => now(),
                    'tries' => $job->tries + 1,
                    'updated_at' => now(),
                ]);
            if ($won === 1) {
                return $job->refresh();
            }
        }

        return null;
    }

    /** The helper's own numbers, fresh with every claim (fair sharing reads them). */
    private function rememberHelper(int $accountId, array $data): void
    {
        $fields = [
            'exchange_role' => 'helper',
            'monitor_running' => true,
            'last_seen_at' => now(),
        ];
        foreach (['chances_left', 'chances_limit', 'sim_count'] as $k) {
            if (isset($data[$k])) {
                $fields[$k] = (int) $data[$k];
            }
        }
        if (array_key_exists('slsh_balance', $data)) {
            $fields['slsh_balance'] = $data['slsh_balance'];
            $fields['slsh_balance_at'] = $data['slsh_balance'] === null ? null : now();
        }
        DeviceStatus::query()->updateOrCreate(
            ['app_account_id' => $accountId, 'device_id' => $data['device_id']],
            $fields,
        );
    }

    /** Helper phone reports the job it claimed: done | failed | unconfirmed | retry. */
    public function result(Request $request, int $job): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:128'],
            'status' => ['required', 'string', 'in:done,failed,unconfirmed,retry'],
            'message' => ['nullable', 'string', 'max:255'],
        ]);
        $auth = $this->authorizeDevice($request, $data['device_id']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        /** @var ExchangeJob|null $row */
        $row = ExchangeJob::query()->where('app_account_id', $auth)->find($job);
        if ($row === null || $row->helper_device_id !== $data['device_id']) {
            return response()->json(['message' => 'Job not found for this device'], 404);
        }
        if ($row->status !== 'claimed') {
            // Already settled (e.g. a re-sent report): accept it quietly, change nothing.
            return response()->json(['ok' => true, 'job' => $this->jobJson($row)]);
        }

        $status = $data['status'];
        if ($status === 'retry') {
            // Nothing went through: let a phone try again, up to MAX_TRIES in all.
            $status = $row->tries >= ExchangeJob::MAX_TRIES ? 'failed' : 'pending';
        }
        $row->forceFill([
            'status' => $status,
            'message' => $data['message'] ?? null,
            'helper_device_id' => $status === 'pending' ? null : $row->helper_device_id,
            'claimed_at' => $status === 'pending' ? null : $row->claimed_at,
            'finished_at' => in_array($status, ExchangeJob::OPEN, true) ? null : now(),
        ])->save();

        return response()->json(['ok' => true, 'job' => $this->jobJson($row)]);
    }

    /**
     * Main phone takes back a hand-off no helper has claimed yet: one of its SIMs can dial *277*
     * again, so it exchanges the dollars itself. Only the phone that handed it over, and only
     * while still pending: a claimed job stays with its helper (409). Atomic, so a helper's
     * claim and a take-back can never both win.
     */
    public function takeBack(Request $request, int $job): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:128'],
        ]);
        $auth = $this->authorizeDevice($request, $data['device_id']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $taken = ExchangeJob::query()
            ->where('app_account_id', $auth)
            ->whereKey($job)
            ->where('main_device_id', $data['device_id'])
            ->where('status', 'pending')
            ->update([
                'status' => 'failed',
                'message' => 'Taken back by the main phone',
                'finished_at' => now(),
                'updated_at' => now(),
            ]);

        /** @var ExchangeJob|null $row */
        $row = ExchangeJob::query()->where('app_account_id', $auth)->find($job);
        if ($row === null || $row->main_device_id !== $data['device_id']) {
            return response()->json(['message' => 'Job not found for this device'], 404);
        }
        if ($taken === 0) {
            return response()->json(['message' => 'Job is no longer waiting', 'job' => $this->jobJson($row)], 409);
        }

        return response()->json(['ok' => true, 'job' => $this->jobJson($row)]);
    }

    /**
     * Helper phone's Requests screen: the account's jobs waiting for any helper (in line order) and
     * the jobs this phone took in the last [days] days. Read-only: viewing never claims a job and
     * never marks the phone as asking for work.
     */
    public function mine(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:128'],
            'days' => ['nullable', 'integer', 'min:1', 'max:31'],
        ]);
        $auth = $this->authorizeDevice($request, $data['device_id']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }
        ExchangeJob::expireStaleClaims($auth);
        $ms = fn (?\DateTimeInterface $t) => $t === null ? null : Carbon::instance($t)->getTimestampMs();

        $queue = ExchangeJob::query()
            ->where('app_account_id', $auth)
            ->where('status', 'pending')
            ->where('main_device_id', '!=', $data['device_id'])
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->values()
            ->map(fn (ExchangeJob $j, int $i) => [
                'id' => $j->id,
                'usd' => $j->usd,
                'slsh' => $j->slsh,
                'rate' => $j->rate,
                'tries' => $j->tries,
                'position' => $i + 1,
                'message' => $j->message,
                'created_at_ms' => $ms($j->created_at),
            ]);

        $jobs = ExchangeJob::query()
            ->where('app_account_id', $auth)
            ->where('helper_device_id', $data['device_id'])
            ->where('created_at', '>=', now()->subDays((int) ($data['days'] ?? 7)))
            ->latest('id')
            ->limit(300)
            ->get()
            ->map(fn (ExchangeJob $j) => [
                'id' => $j->id,
                'usd' => $j->usd,
                'slsh' => $j->slsh,
                'rate' => $j->rate,
                'status' => $j->status,
                'tries' => $j->tries,
                'message' => $j->message,
                'created_at_ms' => $ms($j->created_at),
                'claimed_at_ms' => $ms($j->claimed_at),
                'finished_at_ms' => $ms($j->finished_at),
            ]);

        return response()->json([
            'ok' => true,
            'queue' => $queue,
            'jobs' => $jobs->values(),
            'server_ms' => now()->getTimestampMs(),
        ]);
    }

    /** A phone's finished *277* attempts (portal Exchange page). Re-sent ones are skipped. */
    public function attempts(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'max:128'],
            'attempts' => ['present', 'array', 'max:100'],
            'attempts.*.id' => ['required', 'string', 'max:64'],
            'attempts.*.at_ms' => ['required', 'integer', 'min:0'],
            'attempts.*.usd' => ['required', 'numeric', 'min:0'],
            'attempts.*.slsh' => ['required', 'numeric', 'min:0'],
            'attempts.*.status' => ['required', 'string', 'in:success,failed,unconfirmed,insufficient,limit'],
            'attempts.*.source' => ['required', 'string', 'in:sms,job'],
            'attempts.*.job_id' => ['nullable', 'integer'],
            'attempts.*.message' => ['nullable', 'string', 'max:255'],
        ]);
        $auth = $this->authorizeDevice($request, $data['device_id']);
        if ($auth instanceof JsonResponse) {
            return $auth;
        }

        $now = now();
        $jobIds = ExchangeJob::query()
            ->where('app_account_id', $auth)
            ->whereIn('id', array_filter(array_column($data['attempts'], 'job_id')))
            ->pluck('id')
            ->all();
        $rows = array_map(fn (array $a) => [
            'app_account_id' => $auth,
            'device_id' => $data['device_id'],
            'client_attempt_id' => $a['id'],
            'usd' => $a['usd'],
            'slsh' => $a['slsh'],
            'status' => $a['status'],
            'source' => $a['source'],
            'exchange_job_id' => in_array($a['job_id'] ?? null, $jobIds, true) ? $a['job_id'] : null,
            'message' => $a['message'] ?? null,
            'attempted_at' => $this->fromMs($a['at_ms']),
            'received_at' => $now,
        ], $data['attempts']);
        if ($rows !== []) {
            ExchangeAttempt::query()->insertOrIgnore($rows);
        }

        return response()->json(['ok' => true, 'stored' => count($rows)]);
    }

    private function jobJson(ExchangeJob $j): array
    {
        return [
            'id' => $j->id,
            'client_id' => $j->client_id,
            'status' => $j->status,
            'usd' => $j->usd,
            'slsh' => $j->slsh,
            'tries' => $j->tries,
            'helper' => $j->helper_device_id === null ? '' : 'Helper •••'.substr($j->helper_device_id, -4),
            'message' => $j->message,
            'finished_at_ms' => $j->finished_at?->getTimestampMs(),
        ];
    }

    /** Same checks as the heartbeat: valid token, for this device, activated. Returns the account id. */
    private function authorizeDevice(Request $request, string $deviceId): int|JsonResponse
    {
        $claims = $this->decodeBearer($request);
        if ($claims === null) {
            return response()->json(['message' => 'Missing or invalid bearer token'], 401);
        }
        $deviceId = trim($deviceId);
        if (($claims->did ?? '') !== $deviceId) {
            return response()->json(['message' => 'Device mismatch'], 403);
        }
        $accountId = (int) ($claims->aid ?? 0);
        $licenseId = (int) ($claims->lid ?? $claims->sub ?? 0);
        /** @var License|null $license */
        $license = License::query()->find($licenseId);
        if ($accountId <= 0 || $license === null || (int) $license->app_account_id !== $accountId) {
            return response()->json(['message' => 'License not found for account'], 403);
        }
        if (! $license->isUsable()) {
            return response()->json(['message' => 'License expired or revoked'], 403);
        }
        $activated = LicenseActivation::query()
            ->where('license_id', $license->id)
            ->where('device_id', $deviceId)
            ->exists();
        if (! $activated) {
            return response()->json(['message' => 'Not activated on this device'], 403);
        }

        return $accountId;
    }

    private function fromMs(int $ms): Carbon
    {
        $at = Carbon::createFromTimestampMs($ms);

        return $ms <= 0 || $at->gt(now()->addMinutes(5)) ? now() : $at;
    }
}
