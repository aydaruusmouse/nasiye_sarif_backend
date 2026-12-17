<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\DeviceEvent;
use App\Models\DeviceStatus;
use App\Services\CustomerSearch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
    private const FILTERS = ['all', 'online', 'problem', 'offline', 'stopped', 'outdated'];

    public function index(Request $request): View
    {
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : 'all';

        $devices = DeviceStatus::query()
            ->with('appAccount')
            ->orderByDesc('last_seen_at')
            ->get();

        $latestVersionCode = (int) $devices->max('app_version_code');

        $counts = ['all' => $devices->count(), 'outdated' => 0];
        foreach (['online', 'problem', 'offline', 'stopped'] as $state) {
            $counts[$state] = 0;
        }
        foreach ($devices as $device) {
            $counts[$device->state()]++;
            if ($device->app_version_code !== null && $device->app_version_code < $latestVersionCode) {
                $counts['outdated']++;
            }
        }

        $shown = match ($filter) {
            'all' => $devices,
            'outdated' => $devices->filter(
                fn (DeviceStatus $d) => $d->app_version_code !== null && $d->app_version_code < $latestVersionCode
            ),
            default => $devices->filter(fn (DeviceStatus $d) => $d->state() === $filter),
        };

        // Offline and problem phones first — those need attention.
        $order = ['offline' => 0, 'problem' => 1, 'online' => 2, 'stopped' => 3];
        $shown = $shown->sortBy(fn (DeviceStatus $d) => $order[$d->state()])->values();

        return view('portal.devices.index', [
            'devices' => $shown,
            'counts' => $counts,
            'filter' => $filter,
            'latestVersionCode' => $latestVersionCode,
        ]);
    }

    /** Event types as shown on the device page (searchable by these words too). */
    public const EVENT_LABELS = [
        'transfer' => 'Transfer',
        'transfer_confirmed' => 'Confirmed by SMS',
        'error' => 'Error',
        'monitor_start' => 'Monitor started',
        'monitor_stop' => 'Monitor stopped',
    ];

    public function show(Request $request, DeviceStatus $device): View
    {
        $device->load('appAccount');
        $q = CustomerSearch::searchText($request);
        $from = CustomerSearch::dateParam($request, 'from');
        $to = CustomerSearch::dateParam($request, 'to');

        $query = DeviceEvent::query()
            ->where('app_account_id', $device->app_account_id)
            ->where('device_id', $device->device_id);
        if ($q !== '') {
            $like = CustomerSearch::like($q);
            $day = CustomerSearch::parseSearchDate($q);
            $types = array_keys(array_filter(self::EVENT_LABELS, fn ($label) => stripos($label, $q) !== false));
            $amount = ltrim($q, '$');
            $query->where(function ($w) use ($like, $day, $types, $amount) {
                $w->where('message', 'like', $like)
                    ->orWhere('status', 'like', $like)
                    ->orWhere('type', 'like', $like);
                if ($types) {
                    $w->orWhereIn('type', $types);
                }
                if (is_numeric($amount)) {
                    $w->orWhere('amount', (float) $amount);
                }
                if ($day !== null) {
                    $w->orWhereBetween('occurred_at', $day);
                }
            });
        }
        CustomerSearch::dateRange($query, 'occurred_at', $from, $to);

        $events = $query->orderByDesc('occurred_at')->orderByDesc('id')->paginate(100)->withQueryString();

        return view('portal.devices.show', [
            'device' => $device,
            'events' => $events,
            'typeLabels' => self::EVENT_LABELS,
            'q' => $q,
            'from' => $from,
            'to' => $to,
        ]);
    }
}
