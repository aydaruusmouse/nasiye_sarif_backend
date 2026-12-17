@php
    // Search bar for a table.
    //  client mode (default): filters the rows of table#$target as you type — every column, dates
    //    (<x-date>) by day/month and a From/To range. For tables that show all their rows.
    //  server mode: a GET form (q, from, to) for paged tables; keep = other query params to carry.
    // Use: @include('portal.partials.table-search', ['search' => ['search' => ['target' => 'tbl-x', ...]]])
    // Settings are passed as $search (an array) so they never clash with the page's own variables.
    $o = $search ?? [];
    $mode = $o['mode'] ?? 'client';
    $dates = $o['dates'] ?? false;
    $compact = $o['compact'] ?? false;
    $keep = $o['keep'] ?? [];
    $q = $o['q'] ?? '';
    $from = $o['from'] ?? '';
    $to = $o['to'] ?? '';
    $placeholder = $o['placeholder'] ?? 'Search this table…';
    $target = $o['target'] ?? '';
    $count = $o['count'] ?? '';
    $action = $o['action'] ?? url()->current();
@endphp
<form class="tsearch {{ $compact ? 'tsearch--compact' : '' }}" role="search" method="GET"
    action="{{ $action }}"
    data-table-search="{{ $mode }}" @if($mode === 'client') data-target="{{ $target }}" @endif>
    <div class="cust-search tsearch-input">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="q" value="{{ $q }}" autocomplete="off" placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}">
        <button type="button" class="cust-search-clear" data-tsearch-clear title="Clear" aria-label="Clear search" @if($q === '') hidden @endif>×</button>
    </div>
    @if($dates)
        <label class="tsearch-date"><span>From</span><input type="date" name="from" value="{{ $from }}"></label>
        <label class="tsearch-date"><span>To</span><input type="date" name="to" value="{{ $to }}"></label>
    @endif
    @foreach($keep as $name => $value)
        @if($value !== null && $value !== '')<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endif
    @endforeach
    <span class="tsearch-count" data-tsearch-count>{{ $count }}</span>
</form>
