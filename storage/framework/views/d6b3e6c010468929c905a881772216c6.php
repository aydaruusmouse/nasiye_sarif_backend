<?php $__env->startSection('title', 'My customers'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>My customers</h1>
        <p>App users marked to your agent code. License keys appear only right after you create them.</p>
    </div>
    <button type="button" class="btn btn--primary" data-open-modal="modal-new-customer">+ Create new Customer</button>
</div>

<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => [
        'mode' => 'server', 'dates' => true, 'q' => $f['q'], 'from' => $f['from'], 'to' => $f['to'],
        'placeholder' => 'Search username, phone, exchange #, name, status or a date (25/11/2026, 2026-11)…',
        'count' => $accounts->total().($f['q'] !== '' || $f['from'] !== '' || $f['to'] !== '' ? ' found' : ' customers'),
    ]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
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
                <?php $__empty_1 = true; $__currentLoopData = $accounts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php $license = $account->primaryLicense(); ?>
                    <tr>
                        <td class="col-data"><?php echo e($account->username ?: '—'); ?></td>
                        <td class="col-data"><span class="cell-mono"><?php echo e($account->phone); ?></span></td>
                        <td class="col-data"><span class="cell-mono"><?php echo e($account->exchange_number ?: '—'); ?></span></td>
                        <td class="col-status"><?php echo $__env->make('portal.partials.license-status', ['account' => $account], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                        <td class="col-remaining"><?php echo e($license?->remainingDaysLabel() ?? '—'); ?></td>
                        <td class="col-actions cell-actions">
                            <a href="<?php echo e(route('agent.customers.show', $account)); ?>" class="link-arrow">Open</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:2.5rem;color:var(--text-secondary);">
                            <?php if(request()->filled('q') || request()->filled('from') || request()->filled('to')): ?>
                                Nothing matches your search. <a href="<?php echo e(url()->current()); ?>">Show all</a>
                            <?php else: ?>
                                No marked customers yet. Create one after you sell the app.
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
        <?php if($accounts->hasMorePages()): ?>
            <a href="<?php echo e($accounts->nextPageUrl()); ?>">Next →</a>
        <?php else: ?>
            <span>Next →</span>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php echo $__env->make('portal.partials.modal-new-customer', [
    'action' => route('agent.customers.store'),
    'includeAgent' => false,
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/agent/customers/index.blade.php ENDPATH**/ ?>