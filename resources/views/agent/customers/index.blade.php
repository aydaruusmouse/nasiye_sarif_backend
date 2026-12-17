@extends('portal.layout')

@section('title', 'My customers')

@section('content')
<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>My customers</h1>
        <p>App users marked to your agent code. License keys appear only right after you create them.</p>
    </div>
    <button type="button" class="btn btn--primary" data-open-modal="modal-new-customer">+ Create new Customer</button>
</div>

<div class="card card--flush">
    @include('portal.partials.table-search', ['search' => [
        'mode' => 'server', 'dates' => true, 'q' => $f['q'], 'from' => $f['from'], 'to' => $f['to'],
        'placeholder' => 'Search username, phone, exchange #, name, status or a date (25/11/2026, 2026-11)…',
        'count' => $accounts->total().($f['q'] !== '' || $f['from'] !== '' || $f['to'] !== '' ? ' found' : ' customers'),
    ]])
    <div class="table-wrap">
        <table class="data-table data-table--customers">
            <thead>
                <tr>
                    <th class="col-data">Username</th>
                    <th class="col-data">Phone</th>
                    <th class="col-data">Exchange #</th>
                    <th class="col-status">Status</th>
                    <th class="col-remaining">Remaining</th>
                    <th class="col-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accounts as $account)
                    @php $license = $account->primaryLicense(); @endphp
                    <tr>
                        <td class="col-data">{{ $account->username ?: '—' }}</td>
                        <td class="col-data"><span class="cell-mono">{{ $account->phone }}</span></td>
                        <td class="col-data"><span class="cell-mono">{{ $account->exchange_number ?: '—' }}</span></td>
                        <td class="col-status">@include('portal.partials.license-status', ['account' => $account])</td>
                        <td class="col-remaining">{{ $license?->remainingDaysLabel() ?? '—' }}</td>
                        <td class="col-actions cell-actions">
                            <a href="{{ route('agent.customers.show', $account) }}" class="link-arrow">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:2.5rem;color:var(--text-secondary);">
                            @if(request()->filled('q') || request()->filled('from') || request()->filled('to'))
                                Nothing matches your search. <a href="{{ url()->current() }}">Show all</a>
                            @else
                                No marked customers yet. Create one after you sell the app.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($accounts->hasPages())
    <div class="pagination-bar">
        @if($accounts->onFirstPage())
            <span>← Previous</span>
        @else
            <a href="{{ $accounts->previousPageUrl() }}">← Previous</a>
        @endif
        @if($accounts->hasMorePages())
            <a href="{{ $accounts->nextPageUrl() }}">Next →</a>
        @else
            <span>Next →</span>
        @endif
    </div>
@endif

@include('portal.partials.modal-new-customer', [
    'action' => route('agent.customers.store'),
    'includeAgent' => false,
])
@endsection
