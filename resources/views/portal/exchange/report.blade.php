@extends('portal.layout')

@section('title', 'Exchange reports')

@section('content')
<div class="page-header">
    <h1>Exchange reports</h1>
    <p>*277* exchanges by day, week (from Saturday) or month, in Somali time. Dollars and shillings count
        successful exchanges only. Unconfirmed ones may have moved money: check them with the customer.</p>
</div>

<form method="GET" action="{{ route('portal.exchange.report') }}" class="card ex-filters">
    <div>
        <label for="r-customer">Customer</label>
        <select id="r-customer" name="customer">
            <option value="">All customers</option>
            @foreach($accounts as $acc)
                <option value="{{ $acc->id }}" @selected($report->accountId === $acc->id)>{{ $acc->username ?: $acc->phone }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="r-from">From</label>
        <input id="r-from" type="date" name="from" value="{{ $report->from->toDateString() }}">
    </div>
    <div>
        <label for="r-to">To</label>
        <input id="r-to" type="date" name="to" value="{{ $report->to->toDateString() }}">
    </div>
    <div>
        <label for="r-group">Group by</label>
        <select id="r-group" name="group">
            <option value="day" @selected($report->group === 'day')>Day</option>
            <option value="week" @selected($report->group === 'week')>Week</option>
            <option value="month" @selected($report->group === 'month')>Month</option>
        </select>
    </div>
    <div class="ex-filter-actions">
        <button type="submit" class="btn btn--primary">Show</button>
        <a href="{{ route('portal.exchange.export', $query + ['kind' => 'summary']) }}" class="btn btn--secondary" data-turbo="false">Download summary (CSV)</a>
        <a href="{{ route('portal.exchange.export', $query + ['kind' => 'transactions']) }}" class="btn btn--secondary" data-turbo="false">Download transactions (CSV)</a>
    </div>
</form>

<div class="stat-grid">
    <div class="stat-card stat-card--ok">
        <div class="stat-value">${{ number_format($totals['usd'], 2) }}</div>
        <div class="stat-label">Dollars exchanged</div>
        <div class="stat-delta">{{ $totals['rate'] ? 'average rate '.number_format($totals['rate']) : 'no exchanges' }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">{{ number_format($totals['slsh']) }}</div>
        <div class="stat-label">Shillings out</div>
    </div>
    <div class="stat-card stat-card--ok">
        <div class="stat-value">{{ $totals['success'] }}<span class="stat-of"> / {{ $totals['attempts'] }}</span></div>
        <div class="stat-label">Succeeded / attempts</div>
        <div class="stat-delta">{{ $totals['limit'] }} stopped by the daily limit</div>
    </div>
    <div class="stat-card {{ $totals['failed'] + $totals['unconfirmed'] > 0 ? 'stat-card--danger' : '' }}">
        <div class="stat-value">{{ $totals['failed'] }}<span class="stat-of"> failed</span></div>
        <div class="stat-label">{{ $totals['unconfirmed'] }} unconfirmed</div>
    </div>
    <div class="stat-card {{ $outstanding > 0 ? 'stat-card--warn' : '' }}">
        <div class="stat-value">{{ $outstanding }}</div>
        <div class="stat-label">Outstanding helper requests</div>
        <div class="stat-delta">waiting or being dialed now</div>
    </div>
</div>

<div class="card card--flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr>
                <th>{{ ucfirst($report->group) }}</th><th>Customer</th><th>Attempts</th><th>Succeeded</th>
                <th>Failed</th><th>Unconfirmed</th><th>Daily limit</th><th>Dollars</th><th>Shillings</th><th>Avg rate</th>
            </tr></thead>
            <tbody>
                @forelse($rows as $r)
                    <tr>
                        <td>{{ $r['label'] }}</td>
                        <td>{{ $r['account']?->username ?? $r['account']?->phone ?? '—' }}</td>
                        <td>{{ $r['attempts'] }}</td>
                        <td>{{ $r['success'] }} <span class="cell-sub">{{ $r['attempts'] ? round($r['success'] * 100 / $r['attempts']) : 0 }}%</span></td>
                        <td>{{ $r['failed'] ?: '—' }}</td>
                        <td>@if($r['unconfirmed'])<span class="badge badge--danger">{{ $r['unconfirmed'] }}</span>@else — @endif</td>
                        <td>{{ $r['limit'] ?: '—' }}</td>
                        <td>${{ number_format($r['usd'], 2) }}</td>
                        <td>{{ number_format($r['slsh']) }}</td>
                        <td>{{ $r['rate'] ? number_format($r['rate']) : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" style="text-align:center;padding:2rem;color:var(--text-secondary);">No *277* attempts from {{ $report->from->format('d M Y') }} to {{ $report->to->format('d M Y') }}.</td></tr>
                @endforelse
            </tbody>
            @if($rows->isNotEmpty())
                <tfoot><tr>
                    <td colspan="2"><strong>Total</strong></td>
                    <td><strong>{{ $totals['attempts'] }}</strong></td>
                    <td><strong>{{ $totals['success'] }}</strong></td>
                    <td><strong>{{ $totals['failed'] }}</strong></td>
                    <td><strong>{{ $totals['unconfirmed'] }}</strong></td>
                    <td><strong>{{ $totals['limit'] }}</strong></td>
                    <td><strong>${{ number_format($totals['usd'], 2) }}</strong></td>
                    <td><strong>{{ number_format($totals['slsh']) }}</strong></td>
                    <td><strong>{{ $totals['rate'] ? number_format($totals['rate']) : '—' }}</strong></td>
                </tr></tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
