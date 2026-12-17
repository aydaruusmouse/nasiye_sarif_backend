<?php $__env->startSection('title', 'Customers'); ?>

<?php $__env->startSection('content'); ?>
<?php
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
?>

<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>Customers</h1>
        <p>Each row is an app user. License keys are revealed only on the detail page right after creation.</p>
    </div>
    <button type="button" class="btn btn--primary" data-open-modal="modal-new-customer">+ New customer</button>
</div>

<form method="GET" action="<?php echo e(route('portal.customers.index')); ?>" class="card cust-toolbar" data-cust-search>
    <div class="cust-search">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="q" value="<?php echo e($f['q']); ?>" autocomplete="off"
            placeholder="Search username, exchange #, phone, name, agent, label, ID or a date (25/11/2026, 2026-11)…"
            aria-label="Search customers">
        <?php if($f['q'] !== ''): ?>
            <a class="cust-search-clear" href="<?php echo e($listUrl(['q' => ''])); ?>" title="Clear search" aria-label="Clear search">×</a>
        <?php endif; ?>
    </div>

    <input type="hidden" name="status" value="<?php echo e($f['status']); ?>">

    <div class="cust-chips" role="tablist" aria-label="License status">
        <?php $__currentLoopData = $chips; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <a href="<?php echo e($chipUrl($key)); ?>" class="cust-chip cust-chip--<?php echo e($key ?: 'all'); ?> <?php echo e($f['status'] === $key ? 'active' : ''); ?>">
                <?php if($key !== ''): ?><span class="dot"></span><?php endif; ?>
                <?php echo e($label); ?> <b><?php echo e($counts[$key ?: 'all']); ?></b>
            </a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>

    <div class="cust-filters">
        <div>
            <label for="f-agent">Agent</label>
            <select id="f-agent" name="agent" data-autosubmit>
                <option value="">All agents</option>
                <option value="none" <?php if($f['agent'] === 'none'): echo 'selected'; endif; ?>>No agent</option>
                <?php $__currentLoopData = $agents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $agent): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <option value="<?php echo e($agent->id); ?>" <?php if($f['agent'] === (string) $agent->id): echo 'selected'; endif; ?>><?php echo e($agent->name); ?> (<?php echo e($agent->code); ?>)</option>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </select>
        </div>
        <div>
            <label for="f-date-field">Date</label>
            <select id="f-date-field" name="date_field" data-autosubmit>
                <option value="created" <?php if($f['date_field'] === 'created'): echo 'selected'; endif; ?>>Created</option>
                <option value="expires" <?php if($f['date_field'] === 'expires'): echo 'selected'; endif; ?>>License expires</option>
            </select>
        </div>
        <div>
            <label for="f-from">From</label>
            <input id="f-from" type="date" name="from" value="<?php echo e($f['from']); ?>" data-autosubmit>
        </div>
        <div>
            <label for="f-to">To</label>
            <input id="f-to" type="date" name="to" value="<?php echo e($f['to']); ?>" data-autosubmit>
        </div>
        <div>
            <label for="f-sort">Sort</label>
            <select id="f-sort" name="sort" data-autosubmit>
                <option value="newest" <?php if($f['sort'] === 'newest'): echo 'selected'; endif; ?>>Newest first</option>
                <option value="oldest" <?php if($f['sort'] === 'oldest'): echo 'selected'; endif; ?>>Oldest first</option>
                <option value="expiry" <?php if($f['sort'] === 'expiry'): echo 'selected'; endif; ?>>Expires soonest</option>
                <option value="name" <?php if($f['sort'] === 'name'): echo 'selected'; endif; ?>>Username A–Z</option>
            </select>
        </div>
        <div class="cust-filter-actions">
            <button type="submit" class="btn btn--primary">Search</button>
            <?php if($filtering || $f['sort'] !== 'newest'): ?>
                <a href="<?php echo e(route('portal.customers.index')); ?>" class="btn btn--secondary">Reset</a>
            <?php endif; ?>
        </div>
    </div>
</form>

<div class="cust-summary">
    <span>
        <?php if($accounts->total() === 0): ?>
            No customers
        <?php else: ?>
            Showing <strong><?php echo e($accounts->firstItem()); ?>–<?php echo e($accounts->lastItem()); ?></strong> of <strong><?php echo e($accounts->total()); ?></strong>
            <?php echo e($filtering ? 'matching' : ''); ?> customer<?php echo e($accounts->total() === 1 ? '' : 's'); ?>

        <?php endif; ?>
    </span>
    <?php if($f['from'] !== '' || $f['to'] !== ''): ?>
        <span><?php echo e($f['date_field'] === 'expires' ? 'License expires' : 'Created'); ?>

            <?php echo e($f['from'] !== '' ? 'from '.\Illuminate\Support\Carbon::parse($f['from'])->format('j M Y') : ''); ?>

            <?php echo e($f['to'] !== '' ? 'to '.\Illuminate\Support\Carbon::parse($f['to'])->format('j M Y') : ''); ?></span>
    <?php endif; ?>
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
                <?php $__empty_1 = true; $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $license = $account->primaryLicense();
                        $display = $account->username ?: $account->phone;
                        $days = $license?->remainingDays();
                    ?>
                    <tr>
                        <td class="col-data">
                            <div class="cust-who">
                                <span class="cust-avatar" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($display, 0, 2))); ?></span>
                                <div>
                                    <div class="cust-name"><?php echo $hl($account->username ?: '—'); ?></div>
                                    <div class="cell-sub" title="<?php echo e(collect(['#'.$account->id, $account->name, $license?->label])->filter()->implode(' · ')); ?>">
                                        #<?php echo e($account->id); ?><?php if($account->name): ?> · <?php echo $hl($account->name); ?><?php endif; ?>
                                        <?php if($license?->label): ?> · <?php echo $hl($license->label); ?><?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="col-data">
                            <div class="cell-mono"><?php echo $hl($account->phone); ?></div>
                            <div class="cell-sub">Exchange # <span class="cell-mono"><?php echo $hl($account->exchange_number ?: '—'); ?></span></div>
                        </td>
                        <td class="col-agent">
                            <?php if($account->agent): ?>
                                <a href="<?php echo e(route('portal.agents.show', $account->agent)); ?>"><?php echo $hl($account->agent->name); ?></a>
                                <div class="cell-sub"><?php echo $hl($account->agent->code); ?></div>
                            <?php else: ?>
                                <span style="color:var(--text-secondary);">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-status"><?php echo $__env->make('portal.partials.license-status', ['account' => $account], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                        <td class="col-data cell-date">
                            <?php if($license?->expires_at): ?>
                                <div><?php echo e($license->expires_at->format('j M Y')); ?></div>
                                <div class="cell-sub <?php echo e(! $license->isRevoked() && $days !== null && $days >= 0 && $days <= 7 ? 'text-warn' : ''); ?>"><?php echo e($license->remainingDaysLabel()); ?></div>
                            <?php else: ?>
                                <span style="color:var(--text-secondary);"><?php echo e($license ? 'No expiry' : '—'); ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="col-data cell-date">
                            <div title="<?php echo e($account->created_at?->format('j M Y H:i')); ?>"><?php echo e($account->created_at?->format('j M Y') ?? '—'); ?></div>
                        </td>
                        <td class="col-actions">
                            <div class="cell-actions">
                            <button type="button" class="btn btn--secondary btn--tiny"
                                data-open-modal="modal-edit-customer"
                                data-edit-action="<?php echo e(route('portal.customers.update', $account)); ?>"
                                data-username="<?php echo e($account->username); ?>"
                                data-exchange_number="<?php echo e($account->exchange_number); ?>"
                                data-phone="<?php echo e($account->phone); ?>"
                                data-agent_id="<?php echo e($account->agent_id); ?>">Edit</button>
                            <a href="<?php echo e(route('portal.customers.show', $account)); ?>" class="link-arrow">Open</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="7" class="cust-empty">
                            <?php if($filtering): ?>
                                <b>No customers match</b>
                                Try fewer words, another status, or <a href="<?php echo e(route('portal.customers.index')); ?>">clear the filters</a>.
                            <?php else: ?>
                                <b>No customers yet</b>
                                Create one to issue the first license.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if($accounts->hasPages()): ?>
    <div class="pagination-bar">
        <?php if($accounts->onFirstPage()): ?>
            <span>← Previous</span>
        <?php else: ?>
            <a href="<?php echo e($accounts->previousPageUrl()); ?>">← Previous</a>
        <?php endif; ?>
        <span>Page <?php echo e($accounts->currentPage()); ?> of <?php echo e($accounts->lastPage()); ?></span>
        <?php if($accounts->hasMorePages()): ?>
            <a href="<?php echo e($accounts->nextPageUrl()); ?>">Next →</a>
        <?php else: ?>
            <span>Next →</span>
        <?php endif; ?>
    </div>
<?php endif; ?>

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

<?php echo $__env->make('portal.partials.modal-new-customer', [
    'action' => route('portal.customers.store'),
    'includeAgent' => true,
    'agents' => $agents,
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('portal.partials.modal-edit-customer', [
    'updateRoute' => 'portal.customers.update',
    'includeAgent' => true,
    'agents' => $agents,
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/customers/index.blade.php ENDPATH**/ ?>