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

<h2 style="margin:1.5rem 0 .5rem;">Today per phone</h2>
<div class="card card--flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Customer</th><th>Phone</th><th>Attempts today</th><th>Succeeded</th></tr></thead>
            <tbody>
                @forelse($todayByDevice as $row)
                    <tr>
                        <td>{{ $row->appAccount?->username ?? $row->appAccount?->phone ?? '—' }}</td>
                        <td class="cell-mono">{{ $mask($row->device_id) }}</td>
                        <td>{{ $row->used }}</td>
                        <td>{{ (int) $row->ok }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" style="text-align:center;padding:2rem;color:var(--text-secondary);">No attempts today.</td></tr>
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
            <thead><tr><th>When</th><th>Customer</th><th>Phone</th><th>Amount</th><th>From</th><th>Result</th></tr></thead>
            <tbody>
                @forelse($attempts as $a)
                    <tr>
                        <td>{{ $a->attempted_at?->format('d M H:i') }}</td>
                        <td>{{ $a->appAccount?->username ?? $a->appAccount?->phone ?? '—' }}</td>
                        <td class="cell-mono">{{ $mask($a->device_id) }}</td>
                        <td>${{ $a->usd }} <div class="cell-sub">{{ number_format((float) $a->slsh) }} SLSH</div></td>
                        <td>{{ $a->source === 'job' ? 'Helper job' : 'Own deposit' }}</td>
                        <td>
                            <span class="badge {{ $badge($a->status) }}">{{ ucfirst($a->status) }}</span>
                            @if($a->message)<div class="cell-sub">{{ $a->message }}</div>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-secondary);">No attempts yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
