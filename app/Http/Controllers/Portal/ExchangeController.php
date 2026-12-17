<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\ExchangeAttempt;
use App\Models\ExchangeJob;
use Illuminate\View\View;

/** "Exchange": Nasiye Sarif *277* attempts per phone, and deposits handed to helper phones. */
class ExchangeController extends Controller
{
    public function index(): View
    {
        $today = now()->startOfDay();

        return view('portal.exchange.index', [
            'jobs' => ExchangeJob::query()->with('appAccount')->latest('id')->limit(200)->get(),
            'attempts' => ExchangeAttempt::query()->with('appAccount')->latest('attempted_at')->limit(300)->get(),
            'todayByDevice' => ExchangeAttempt::query()
                ->where('attempted_at', '>=', $today)
                ->selectRaw('app_account_id, device_id, count(*) as used, sum(status = \'success\') as ok')
                ->groupBy('app_account_id', 'device_id')
                ->with('appAccount')
                ->get(),
            'openJobs' => ExchangeJob::query()->whereIn('status', ExchangeJob::OPEN)->count(),
        ]);
    }
}
