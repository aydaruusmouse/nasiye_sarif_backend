@extends('portal.layout')

@section('title', 'Exchange')

@php
    $badge = fn (string $s) => match ($s) {
        'success', 'done' => 'badge--ok',
        'pending', 'claimed' => 'badge--muted',
        default => 'badge--danger',
    };
    $mask = fn (?string $d) => $d ? '•••'.substr($d, -4) : '—';
@endphp

@section('content')
<div class="page-header">
    <h1>Exchange</h1>
    <p>Nasiye Sarif phones dial <span class="cell-mono">*277*exchanger*shillings#</span> for each 898 deposit.
        Every attempt uses one of the SIM's daily chances. When they are used up, the deposit goes to a helper
        phone on the same account. Waiting for a helper: <strong>{{ $openJobs }}</strong>.</p>
</div>

@if($alerts)
    <div class="card" style="border-left:4px solid #b45309;margin-top:1rem;">
        <strong>Needs attention</strong>
        <ul style="margin:.5rem 0 0;padding-left:1.1rem;">
            @foreach($alerts as $a)
                <li>{{ $a['customer'] }}: {{ $a['text'] }}</li>
            @endforeach
        </ul>
    </div>
@endif

<h2 style="margin:1.5rem 0 .5rem;">Phones</h2>
<div class="card card--flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Customer</th><th>Phone</th><th>Role</th><th>Status</th><th>Chances left today</th><th>Shillings (*200#)</th><th>Battery</th></tr></thead>
            <tbody>
                @forelse($phones as $p)
                    <tr>
                        <td>{{ $p->appAccount?->username ?? $p->appAccount?->phone ?? '—' }}</td>
                        <td class="cell-mono">{{ $mask($p->device_id) }}@if($p->sim_count > 1) <span class="cell-sub">{{ $p->sim_count }} SIMs</span>@endif</td>
                        <td>{{ $p->exchange_role === 'helper' ? 'Helper' : 'Main' }}</td>
                        <td>
                            @if($fleet->isWorking($p))
                                <span class="badge badge--ok">Working</span>
                            @elseif($p->state() === 'online')
                                <span class="badge badge--muted">Online, monitor off</span>
                            @else
                                <span class="badge badge--danger">Offline</span>
                            @endif
                            <div class="cell-sub">seen {{ $p->last_seen_at?->diffForHumans() ?? 'never' }}</div>
                        </td>
                        <td>
                            @if($p->chances_limit !== null)
                                <strong>{{ $p->chances_left }}</strong> of {{ $p->chances_limit }}
                            @else — @endif
                        </td>
                        <td>
                            @if($p->slsh_balance !== null)
                                {{ number_format((float) $p->slsh_balance) }}
                                <div class="cell-sub">{{ $p->slsh_balance_at?->diffForHumans() }}</div>
                            @else — @endif
                        </td>
                        <td>{{ $p->battery_pct !== null ? $p->battery_pct.'%' : '—' }}@if($p->charging) ⚡@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--text-secondary);">No Nasiye Sarif phone has reported yet.</td></tr>
                @endforelse
            </tbody>
            @if($phones->isNotEmpty())
                <tfoot><tr><td colspan="4"><strong>Chances left today (working phones)</strong></td>
                    <td colspan="3"><strong>{{ $phones->filter(fn ($p) => $fleet->isWorking($p))->sum('chances_left') }}</strong></td></tr></tfoot>
            @endif
        </table>
    </div>
</div>

<h2 style="margin:1.5rem 0 .5rem;">Daily report (14 days)</h2>
<div class="card card--flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Day</th><th>Customer</th><th>Attempts</th><th>Succeeded</th><th>Dollars exchanged</th><th>Shillings out</th></tr></thead>
            <tbody>
                @forelse($daily as $d)
                    <tr>
                        <td>{{ \Illuminate\Support\Carbon::parse($d['day'])->format('D d M') }}</td>
                        <td>{{ $d['account']?->username ?? $d['account']?->phone ?? '—' }}</td>
                        <td>{{ $d['attempts'] }}</td>
                        <td>{{ $d['success'] }} <span class="cell-sub">{{ $d['attempts'] ? round($d['success'] * 100 / $d['attempts']) : 0 }}%</span></td>
                        <td>${{ number_format($d['usd'], 2) }}</td>
                        <td>{{ number_format($d['slsh']) }} SLSH</td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-secondary);">No attempts in the last 14 days.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<h2 style="margin:1.5rem 0 .5rem;">Handed to helper phones</h2>
<div class="card card--flush">
    @include('portal.partials.table-search', ['search' => ["target" => "tbl-exchange-jobs", "placeholder" => "Search customer, status, amount…"]])
    <div class="table-wrap">
        <table id="tbl-exchange-jobs" class="data-table">
            <thead><tr><th>Handed over</th><th>Customer</th><th>Amount</th><th>Main → Helper</th><th>Tries</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($jobs as $job)
                    <tr>
                        <td>{{ $job->created_at?->format('d M H:i') }}</td>
                        <td>{{ $job->appAccount?->username ?? $job->appAccount?->phone ?? '—' }}</td>
                        <td>${{ $job->usd }} <div class="cell-sub">{{ number_format((float) $job->slsh) }} SLSH @ {{ number_format((float) $job->rate) }}</div></td>
                        <td class="cell-mono">{{ $mask($job->main_device_id) }} → {{ $mask($job->helper_device_id) }}</td>
                        <td>{{ $job->tries }}</td>
                        <td>
                            <span class="badge {{ $badge($job->status) }}">{{ ucfirst($job->status) }}</span>
                            @if($job->message)<div class="cell-sub">{{ $job->message }}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-secondary);">Nothing handed over yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<h2 style="margin:1.5rem 0 .5rem;">All *277* attempts</h2>
<div class="card card--flush">
    @include('portal.partials.table-search', ['search' => ["target" => "tbl-exchange-attempts", "placeholder" => "Search customer, status, amount…"]])
    <div class="table-wrap">
        <table id="tbl-exchange-attempts" class="data-table">
            <thead><tr><th>When</th><th>Customer</th><th>Phone</th><th>Amount</th><th>From</th><th>Result</th><th>Telesom reply</th></tr></thead>
            <tbody>
                @forelse($attempts as $a)
                    <tr>
                        <td>{{ $a->attempted_at?->format('d M H:i') }}</td>
                        <td>{{ $a->appAccount?->username ?? $a->appAccount?->phone ?? '—' }}</td>
                        <td class="cell-mono">{{ $mask($a->device_id) }}</td>
                        <td>${{ $a->usd }} <div class="cell-sub">{{ number_format((float) $a->slsh) }} SLSH</div></td>
                        <td>{{ $a->source === 'job' ? 'Helper job' : 'Own deposit' }}</td>
                        <td>
                            <span class="badge {{ $badge($a->status) }}">{{ $a->status === 'limit' ? 'Daily limit' : ucfirst($a->status) }}</span>
                        </td>
                        <td class="cell-sub" style="max-width:24rem;white-space:normal;">{{ $a->message ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--text-secondary);">No attempts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
