<?php $__env->startSection('title', $agent->name); ?>

<?php $__env->startSection('content'); ?>
<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:1rem;">
    <div>
    <h1><?php echo e($agent->name); ?></h1>
    <p>
        Mark code <span class="cell-mono"><?php echo e($agent->code); ?></span>
        · <?php echo e($agent->phone); ?>

        · <?php echo e($agent->email); ?>

        · Exchange commission <span class="cell-mono"><?php echo e(number_format((float) $agent->exchange_commission, 2)); ?>%</span>
        <?php if($agent->is_active): ?>
            · <span class="badge badge--ok">Active</span>
        <?php else: ?>
            · <span class="badge" style="background:var(--danger-bg);color:#b91c1c;">Disabled</span>
        <?php endif; ?>
    </p>
    </div>
    <button type="button" class="btn btn--secondary btn--tiny"
        data-open-modal="modal-edit-agent"
        data-edit-action="<?php echo e(route('portal.agents.update', $agent)); ?>"
        data-name="<?php echo e($agent->name); ?>"
        data-phone="<?php echo e($agent->phone); ?>"
        data-email="<?php echo e($agent->email); ?>"
        data-exchange_commission="<?php echo e(number_format((float) $agent->exchange_commission, 2, '.', '')); ?>">Edit agent</button>
</div>

<?php if(session('plain_agent_password')): ?>
    <div class="flash flash--warn" style="margin-bottom:1.5rem;">
        <strong style="display:block;margin-bottom:0.75rem;">Share with the agent once</strong>
        <div class="secret-box" style="margin-top:0;background:#fffbeb;border-style:solid;">
            <div><strong>Sign-in URL</strong></div>
            <?php echo e(url('/agent/login')); ?>

            <div style="margin:1rem 0 0.5rem;"><strong>Email</strong></div>
            <?php echo e($agent->email); ?>

            <div style="margin:1rem 0 0.5rem;"><strong>Password</strong></div>
            <?php echo e(session('plain_agent_password')); ?>

            <div style="margin:1rem 0 0.5rem;"><strong>Mark code</strong></div>
            <?php echo e($agent->code); ?>

        </div>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-value"><?php echo e($agent->customers_count); ?></div>
        <div class="stat-label">Marked customers</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo e(number_format((float) $agent->exchange_commission, 2)); ?>%</div>
        <div class="stat-label">Exchange commission</div>
    </div>
</div>

<form action="<?php echo e(route('portal.agents.toggle-active', $agent)); ?>" method="post" style="margin-bottom:1.25rem;">
    <?php echo csrf_field(); ?>
    <button type="submit" class="btn <?php echo e($agent->is_active ? 'btn--danger' : 'btn--primary'); ?>">
        <?php echo e($agent->is_active ? 'Disable agent' : 'Enable agent'); ?>

    </button>
</form>

<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => [
        'mode' => 'server', 'dates' => true, 'q' => $f['q'], 'from' => $f['from'], 'to' => $f['to'],
        'placeholder' => 'Search this agent\'s customers: username, phone, exchange #, name or a date…',
        'count' => $customers->total().($f['q'] !== '' || $f['from'] !== '' || $f['to'] !== '' ? ' found' : ' customers'),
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
                <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php $license = $account->primaryLicense(); ?>
                    <tr>
                        <td class="col-data"><?php echo e($account->username ?: '—'); ?></td>
                        <td class="col-data"><span class="cell-mono"><?php echo e($account->phone); ?></span></td>
                        <td class="col-data"><span class="cell-mono"><?php echo e($account->exchange_number ?: '—'); ?></span></td>
                        <td class="col-status"><?php echo $__env->make('portal.partials.license-status', ['account' => $account], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                        <td class="col-remaining"><?php echo e($license?->remainingDaysLabel() ?? '—'); ?></td>
                        <td class="col-actions cell-actions">
                            <button type="button" class="btn btn--secondary btn--tiny"
                                data-open-modal="modal-edit-customer"
                                data-edit-action="<?php echo e(route('portal.customers.update', $account)); ?>"
                                data-username="<?php echo e($account->username); ?>"
                                data-exchange_number="<?php echo e($account->exchange_number); ?>"
                                data-phone="<?php echo e($account->phone); ?>"
                                data-agent_id="<?php echo e($account->agent_id); ?>">Edit</button>
                            <a href="<?php echo e(route('portal.customers.show', $account)); ?>" class="link-arrow">Open</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:2.5rem;color:var(--text-secondary);">
                            <?php if(request()->filled('q') || request()->filled('from') || request()->filled('to')): ?>
                                Nothing matches your search. <a href="<?php echo e(url()->current()); ?>">Show all</a>
                            <?php else: ?>
                                This agent has not marked any customers yet.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if($customers->hasPages()): ?>
    <div class="pagination-bar">
        <?php if($customers->onFirstPage()): ?>
            <span>← Previous</span>
        <?php else: ?>
            <a href="<?php echo e($customers->previousPageUrl()); ?>">← Previous</a>
        <?php endif; ?>
        <?php if($customers->hasMorePages()): ?>
            <a href="<?php echo e($customers->nextPageUrl()); ?>">Next →</a>
        <?php else: ?>
            <span>Next →</span>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="btn-row">
    <a href="<?php echo e(route('portal.agents.index')); ?>" class="btn btn--secondary">← All agents</a>
</div>

<?php echo $__env->make('portal.partials.modal-edit-customer', [
    'updateRoute' => 'portal.customers.update',
    'includeAgent' => true,
    'agents' => $agents,
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php echo $__env->make('portal.partials.modal-edit-agent', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/agents/show.blade.php ENDPATH**/ ?>