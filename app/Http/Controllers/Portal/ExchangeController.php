<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AppAccount;
use App\Models\DeviceStatus;
use App\Models\ExchangeAttempt;
use App\Models\ExchangeJob;
use App\Services\ExchangeFleet;
use Illuminate\View\View;

/** "Exchange": Nasiye Sarif phones, chances left, alerts, daily totals, jobs and every *277* attempt. */
class ExchangeController extends Controller
{
    public function index(ExchangeFleet $fleet): View
    {
        $accounts = AppAccount::query()
            ->whereIn('id', DeviceStatus::query()->whereNotNull('exchange_role')->select('app_account_id'))
            ->orderBy('username')
            ->get();

        $alerts = [];
        foreach ($accounts as $account) {
            foreach ($fleet->alerts($account->id) as $a) {
                $alerts[] = ['customer' => $account->username ?: $account->phone, 'text' => $a['text']];
            }
        }

        // Last 14 days per customer: attempts, successes, dollars in, shillings out.
        $daily = ExchangeAttempt::query()
            ->where('attempted_at', '>=', now()->subDays(13)->startOfDay())
            ->get()
            ->groupBy(fn (ExchangeAttempt $a) => $a->attempted_at->toDateString().'|'.$a->app_account_id)
            ->map(function ($rows, $key) {
                [$day, $accountId] = explode('|', $key);
                $ok = $rows->where('status', 'success');

                return [
                    'day' => $day,
                    'account' => $rows->first()->appAccount,
                    'attempts' => $rows->count(),
                    'success' => $ok->count(),
                    'usd' => $ok->sum(fn ($a) => (float) $a->usd),
                    'slsh' => $ok->sum(fn ($a) => (float) $a->slsh),
                ];
            })
            ->sortByDesc('day')
            ->values();

        return view('portal.exchange.index', [
            'phones' => DeviceStatus::query()->with('appAccount')->whereNotNull('exchange_role')
                ->orderBy('app_account_id')->orderByDesc('last_seen_at')->get(),
            'fleet' => $fleet,
            'alerts' => $alerts,
            'daily' => $daily,
            'jobs' => ExchangeJob::query()->with('appAccount')->latest('id')->limit(200)->get(),
            'attempts' => ExchangeAttempt::query()->with('appAccount')->latest('attempted_at')->limit(300)->get(),
            'openJobs' => ExchangeJob::query()->whereIn('status', ExchangeJob::OPEN)->count(),
        ]);
    }
}
