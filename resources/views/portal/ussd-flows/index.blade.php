@extends('portal.layout')

@section('title', 'USSD flows')

@section('content')
<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>USSD flows</h1>
        <p>Transfer automations every phone downloads. Build one for a new Telesom code; customers pick it in
            Configure → Transfer method → Other USSD. Bank transfer and Phone number stay built into the app.</p>
    </div>
    <a href="{{ route('portal.ussd-flows.create') }}" data-turbo-frame="_top" class="btn btn--primary">+ New flow</a>
</div>

<div class="card card--flush">
    @include('portal.partials.table-search', ['search' => ["target" => "tbl-ussd-flows", "placeholder" => "Search flow name, code, steps…"]])
    <div class="table-wrap">
        <table id="tbl-ussd-flows" class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Key</th>
                    <th>Steps</th>
                    <th>Confirmed by</th>
                    <th>Status</th>
                    <th style="width:14rem;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($flows as $flow)
                    <tr>
                        <td>
                            {{ $flow->name }}
                            @if($flow->description)
                                <div class="cell-sub">{{ $flow->description }}</div>
                            @endif
                        </td>
                        <td><span class="cell-mono">{{ $flow->key }}</span></td>
                        <td><span class="cell-mono">{{ implode(' → ', $flow->previewLines()) }}</span></td>
                        <td class="cell-sub">
                            @php
                                $words = array_merge(\App\Models\UssdFlow::wordList($flow->success_words), \App\Models\UssdFlow::wordList($flow->sms_words));
                            @endphp
                            {{ $words ? implode(', ', $words) : 'built-in receipt words' }}
                        </td>
                        <td>
                            @if($flow->is_active)
                                <span class="badge badge--ok">On</span>
                            @else
                                <span class="badge badge--muted">Off</span>
                            @endif
                        </td>
                        <td class="cell-actions">
                            <div class="btn-row" style="margin:0;">
                                <a href="{{ route('portal.ussd-flows.edit', $flow) }}" data-turbo-frame="_top" class="btn btn--secondary btn--tiny">Edit</a>
                                <form action="{{ route('portal.ussd-flows.toggle-active', $flow) }}" method="post" style="margin:0;">
                                    @csrf
                                    <button type="submit" class="btn btn--secondary btn--tiny">{{ $flow->is_active ? 'Turn off' : 'Turn on' }}</button>
                                </form>
                                <form action="{{ route('portal.ussd-flows.destroy', $flow) }}" method="post" style="margin:0;"
                                    onsubmit="return confirm('Delete this flow? Phones using it stop sending until another method is chosen.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger btn--tiny">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center;padding:2.5rem;color:var(--text-secondary);">
                            No flows yet. Create one when Telesom adds a new transfer code.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
