@extends('portal.layout')

@section('title', 'Customers')

@section('content')
@php
    $f = $filters;
    // Marks the search term inside a value (escaped first, so it's safe to print raw).
    $hl = function (?string $value) use ($f) {
        $safe = e($value ?? '');
        if ($f['q'] === '' || $safe === '') {
            return $safe;
        }
        $needle = preg_quote(e($f['q']), '/');

        return preg_replace('/('.$needle.')/iu', '<mark>$1</mark>', $safe) ?? $safe;
    };
    // List URL with [changes] applied; defaults are left out so links stay short.
    $listUrl = function (array $changes) use ($f) {
        $params = [...$f, ...$changes];
        $defaults = ['q' => '', 'status' => '', 'agent' => '', 'date_field' => 'created', 'from' => '', 'to' => '', 'sort' => 'newest'];
        foreach ($defaults as $key => $default) {
            if (($params[$key] ?? '') === $default) {
                unset($params[$key]);
            }
        }

        return route('portal.customers.index', $params);
    };
    $chipUrl = fn (string $status) => $listUrl(['status' => $status]);
    $chips = [
        '' => 'All',
        'active' => 'Active',
        'expiring' => 'Expiring ≤ 7 days',
        'expired' => 'Expired',
        'revoked' => 'Revoked',
        'none' => 'No license',
    ];
@endphp

<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>Customers</h1>
        <p>Each row is an app user. License keys are revealed only on the detail page right after creation.</p>
    </div>
    <button type="button" class="btn btn--primary" data-open-modal="modal-new-customer">+ New customer</button>
</div>

<form method="GET" action="{{ route('portal.customers.index') }}" class="card cust-toolbar" data-cust-search>
    <div class="cust-search">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="q" value="{{ $f['q'] }}" autocomplete="off"
            placeholder="Search username, exchange #, phone, name, agent, label, ID or a date (25/11/2026, 2026-11)…"
            aria-label="Search customers">
        @if($f['q'] !== '')
            <a class="cust-search-clear" href="{{ $listUrl(['q' => '']) }}" title="Clear search" aria-label="Clear search">×</a>
        @endif
    </div>

    <input type="hidden" name="status" value="{{ $f['status'] }}">

    <div class="cust-chips" role="tablist" aria-label="License status">
        @foreach($chips as $key => $label)
            <a href="{{ $chipUrl($key) }}" class="cust-chip cust-chip--{{ $key ?: 'all' }} {{ $f['status'] === $key ? 'active' : '' }}">
                @if($key !== '')<span class="dot"></span>@endif
                {{ $label }} <b>{{ $counts[$key ?: 'all'] }}</b>
            </a>
        @endforeach
    </div>

    <div class="cust-filters">
        <div>
            <label for="f-agent">Agent</label>
            <select id="f-agent" name="agent" data-autosubmit>
                <option value="">All agents</option>
                <option value="none" @selected($f['agent'] === 'none')>No agent</option>
                @foreach($agents as $agent)
                    <option value="{{ $agent->id }}" @selected($f['agent'] === (string) $agent->id)>{{ $agent->name }} ({{ $agent->code }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="f-date-field">Date</label>
            <select id="f-date-field" name="date_field" data-autosubmit>
                <option value="created" @selected($f['date_field'] === 'created')>Created</option>
                <option value="expires" @selected($f['date_field'] === 'expires')>License expires</option>
            </select>
        </div>
        <div>
            <label for="f-from">From</label>
            <input id="f-from" type="date" name="from" value="{{ $f['from'] }}" data-autosubmit>
        </div>
        <div>
            <label for="f-to">To</label>
            <input id="f-to" type="date" name="to" value="{{ $f['to'] }}" data-autosubmit>
        </div>
        <div>
            <label for="f-sort">Sort</label>
            <select id="f-sort" name="sort" data-autosubmit>
                <option value="newest" @selected($f['sort'] === 'newest')>Newest first</option>
                <option value="oldest" @selected($f['sort'] === 'oldest')>Oldest first</option>
                <option value="expiry" @selected($f['sort'] === 'expiry')>Expires soonest</option>
                <option value="name" @selected($f['sort'] === 'name')>Username A–Z</option>
            </select>
        </div>
        <div class="cust-filter-actions">
            <button type="submit" class="btn btn--primary">Search</button>
            @if($filtering || $f['sort'] !== 'newest')
                <a href="{{ route('portal.customers.index') }}" class="btn btn--secondary">Reset</a>
            @endif
        </div>
    </div>
</form>

<div class="cust-summary">
    <span>
        @if($accounts->total() === 0)
            No customers
        @else
            Showing <strong>{{ $accounts->firstItem() }}–{{ $accounts->lastItem() }}</strong> of <strong>{{ $accounts->total() }}</strong>
            {{ $filtering ? 'matching' : '' }} customer{{ $accounts->total() === 1 ? '' : 's' }}
        @endif
    </span>
    @if($f['from'] !== '' || $f['to'] !== '')
        <span>{{ $f['date_field'] === 'expires' ? 'License expires' : 'Created' }}
            {{ $f['from'] !== '' ? 'from '.\Illuminate\Support\Carbon::parse($f['from'])->format('j M Y') : '' }}
            {{ $f['to'] !== '' ? 'to '.\Illuminate\Support\Carbon::parse($f['to'])->format('j M Y') : '' }}</span>
    @endif
</div>

<div class="card card--flush">
    <div class="table-wrap">
        <table class="data-table data-table--customers">
            <thead>
                <tr>
                    <th class="col-data">Customer</th>
                    <th class="col-data">Phone · Exchange #</th>
                    <th class="col-data">Agent</th>
                    <th class="col-status">Status</th>
                    <th class="col-data">Expires</th>
                    <th class="col-data">Created</th>
                    <th class="col-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($accounts as $account)
                    @php
                        $license = $account->primaryLicense();
                        $display = $account->username ?: $account->phone;
                        $days = $license?->remainingDays();
                    @endphp
                    <tr>
                        <td class="col-data">
                            <div class="cust-who">
                                <span class="cust-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($display, 0, 2)) }}</span>
                                <div>
                                    <div class="cust-name">{!! $hl($account->username ?: '—') !!}</div>
                                    <div class="cell-sub" title="{{ collect(['#'.$account->id, $account->name, $license?->label])->filter()->implode(' · ') }}">
                                        #{{ $account->id }}@if($account->name) · {!! $hl($account->name) !!}@endif
                                        @if($license?->label) · {!! $hl($license->label) !!}@endif
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="col-data">
                            <div class="cell-mono">{!! $hl($account->phone) !!}</div>
                            <div class="cell-sub">Exchange # <span class="cell-mono">{!! $hl($account->exchange_number ?: '—') !!}</span></div>
                        </td>
                        <td class="col-agent">
                            @if($account->agent)
                                <a href="{{ route('portal.agents.show', $account->agent) }}">{!! $hl($account->agent->name) !!}</a>
                                <div class="cell-sub">{!! $hl($account->agent->code) !!}</div>
                            @else
                                <span style="color:var(--text-secondary);">—</span>
                            @endif
                        </td>
                        <td class="col-status">@include('portal.partials.license-status', ['account' => $account])</td>
                        <td class="col-data cell-date">
                            @if($license?->expires_at)
                                <div>{{ $license->expires_at->format('j M Y') }}</div>
                                <div class="cell-sub {{ ! $license->isRevoked() && $days !== null && $days >= 0 && $days <= 7 ? 'text-warn' : '' }}">{{ $license->remainingDaysLabel() }}</div>
                            @else
                                <span style="color:var(--text-secondary);">{{ $license ? 'No expiry' : '—' }}</span>
                            @endif
                        </td>
                        <td class="col-data cell-date">
                            <div title="{{ $account->created_at?->format('j M Y H:i') }}">{{ $account->created_at?->format('j M Y') ?? '—' }}</div>
                        </td>
                        <td class="col-actions">
                            <div class="cell-actions">
                            <button type="button" class="btn btn--secondary btn--tiny"
                                data-open-modal="modal-edit-customer"
                                data-edit-action="{{ route('portal.customers.update', $account) }}"
                                data-username="{{ $account->username }}"
                                data-exchange_number="{{ $account->exchange_number }}"
                                data-phone="{{ $account->phone }}"
                                data-agent_id="{{ $account->agent_id }}">Edit</button>
                            <a href="{{ route('portal.customers.show', $account) }}" class="link-arrow">Open</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="cust-empty">
                            @if($filtering)
                                <b>No customers match</b>
                                Try fewer words, another status, or <a href="{{ route('portal.customers.index') }}">clear the filters</a>.
                            @else
                                <b>No customers yet</b>
                                Create one to issue the first license.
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
        <span>Page {{ $accounts->currentPage() }} of {{ $accounts->lastPage() }}</span>
        @if($accounts->hasMorePages())
            <a href="{{ $accounts->nextPageUrl() }}">Next →</a>
        @else
            <span>Next →</span>
        @endif
    </div>
@endif

<script>
    // Search as you type (pause 350 ms) and apply dropdown / date changes at once. Bound once:
    // this page is loaded again into the Turbo frame on every search.
    (function () {
        if (window.__custSearchBound) return;
        window.__custSearchBound = true;
        var timer = null;
        var typing = false;
        function submit(form) {
            var page = form.querySelector('input[name="page"]');
            if (page) page.remove();
            form.requestSubmit ? form.requestSubmit() : form.submit();
        }
        document.addEventListener('input', function (e) {
            var form = e.target.closest && e.target.closest('form[data-cust-search]');
            if (!form || e.target.name !== 'q') return;
            clearTimeout(timer);
            timer = setTimeout(function () { submit(form); }, 350);
        });
        document.addEventListener('change', function (e) {
            var form = e.target.closest && e.target.closest('form[data-cust-search]');
            if (form && e.target.hasAttribute('data-autosubmit')) submit(form);
        });
        // Keep the cursor in the search box after the list reloads while typing.
        document.addEventListener('keydown', function (e) {
            if (e.target.name === 'q' && e.target.closest('form[data-cust-search]')) typing = true;
        });
        document.addEventListener('turbo:frame-load', function () {
            if (!typing) return;
            typing = false;
            var input = document.querySelector('form[data-cust-search] input[name="q"]');
            if (input) {
                input.focus();
                input.setSelectionRange(input.value.length, input.value.length);
            }
        });
    })();
</script>

@include('portal.partials.modal-new-customer', [
    'action' => route('portal.customers.store'),
    'includeAgent' => true,
    'agents' => $agents,
])
@include('portal.partials.modal-edit-customer', [
    'updateRoute' => 'portal.customers.update',
    'includeAgent' => true,
    'agents' => $agents,
])
@endsection
