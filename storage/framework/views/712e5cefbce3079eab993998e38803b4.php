<?php $__env->startSection('title', 'Agents'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>Agents</h1>
        <p>Field agents who market the app. Each customer they create is marked with their unique code.</p>
    </div>
    <button type="button" class="btn btn--primary" data-open-modal="modal-new-agent">+ New agent</button>
</div>

<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => [
        'mode' => 'server', 'dates' => true, 'q' => $q, 'from' => $from, 'to' => $to,
        'placeholder' => 'Search name, code, phone, email, commission, active/disabled or a date…',
        'count' => ($q !== '' || $from !== '' || $to !== '') ? $agents->total().' found' : $agents->total().' agents',
    ]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Mark code</th>
                    <th>Phone</th>
                    <th>Email</th>
                    <th>Exchange commission</th>
                    <th>Customers</th>
                    <th>Status</th>
                    <th style="width:11rem;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $agents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $agent): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($agent->name); ?></td>
                        <td><span class="cell-mono"><?php echo e($agent->code); ?></span></td>
                        <td><span class="cell-mono"><?php echo e($agent->phone); ?></span></td>
                        <td><?php echo e($agent->email); ?></td>
                        <td><span class="cell-mono"><?php echo e(number_format((float) $agent->exchange_commission, 2)); ?>%</span></td>
                        <td><span class="badge badge--muted"><?php echo e($agent->customers_count); ?></span></td>
                        <td>
                            <?php if($agent->is_active): ?>
                                <span class="badge badge--ok">Active</span>
                            <?php else: ?>
                                <span class="badge" style="background:var(--danger-bg);color:#b91c1c;">Disabled</span>
                            <?php endif; ?>
                        </td>
                        <td class="cell-actions">
                            <button type="button" class="btn btn--secondary btn--tiny"
                                data-open-modal="modal-edit-agent"
                                data-edit-action="<?php echo e(route('portal.agents.update', $agent)); ?>"
                                data-name="<?php echo e($agent->name); ?>"
                                data-phone="<?php echo e($agent->phone); ?>"
                                data-email="<?php echo e($agent->email); ?>"
                                data-exchange_commission="<?php echo e(number_format((float) $agent->exchange_commission, 2, '.', '')); ?>">Edit</button>
                            <a href="<?php echo e(route('portal.agents.show', $agent)); ?>" class="link-arrow">Open</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:2.5rem;color:var(--text-secondary);">
                            <?php if(request()->filled('q') || request()->filled('from') || request()->filled('to')): ?>
                                Nothing matches your search. <a href="<?php echo e(url()->current()); ?>">Show all</a>
                            <?php else: ?>
                                No agents yet. Register one so they can mark app sales.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if($agents->hasPages()): ?>
    <div class="pagination-bar">
        <?php if($agents->onFirstPage()): ?>
            <span>← Previous</span>
        <?php else: ?>
            <a href="<?php echo e($agents->previousPageUrl()); ?>">← Previous</a>
        <?php endif; ?>
        <?php if($agents->hasMorePages()): ?>
            <a href="<?php echo e($agents->nextPageUrl()); ?>">Next →</a>
        <?php else: ?>
            <span>Next →</span>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php echo $__env->make('portal.partials.modal-new-agent', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('portal.partials.modal-edit-agent', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/agents/index.blade.php ENDPATH**/ ?>