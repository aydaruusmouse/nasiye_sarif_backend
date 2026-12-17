<?php $__env->startSection('title', 'USSD flows'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>USSD flows</h1>
        <p>Transfer automations every phone downloads. Build one for a new Telesom code; customers pick it in
            Configure → Transfer method → Other USSD. Bank transfer and Phone number stay built into the app.</p>
    </div>
    <a href="<?php echo e(route('portal.ussd-flows.create')); ?>" data-turbo-frame="_top" class="btn btn--primary">+ New flow</a>
</div>

<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-ussd-flows", "placeholder" => "Search flow name, code, steps…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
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
                <?php $__empty_1 = true; $__currentLoopData = $flows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $flow): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td>
                            <?php echo e($flow->name); ?>

                            <?php if($flow->description): ?>
                                <div class="cell-sub"><?php echo e($flow->description); ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="cell-mono"><?php echo e($flow->key); ?></span></td>
                        <td><span class="cell-mono"><?php echo e(implode(' → ', $flow->previewLines())); ?></span></td>
                        <td class="cell-sub">
                            <?php
                                $words = array_merge(\App\Models\UssdFlow::wordList($flow->success_words), \App\Models\UssdFlow::wordList($flow->sms_words));
                            ?>
                            <?php echo e($words ? implode(', ', $words) : 'built-in receipt words'); ?>

                        </td>
                        <td>
                            <?php if($flow->is_active): ?>
                                <span class="badge badge--ok">On</span>
                            <?php else: ?>
                                <span class="badge badge--muted">Off</span>
                            <?php endif; ?>
                        </td>
                        <td class="cell-actions">
                            <div class="btn-row" style="margin:0;">
                                <a href="<?php echo e(route('portal.ussd-flows.edit', $flow)); ?>" data-turbo-frame="_top" class="btn btn--secondary btn--tiny">Edit</a>
                                <form action="<?php echo e(route('portal.ussd-flows.toggle-active', $flow)); ?>" method="post" style="margin:0;">
                                    <?php echo csrf_field(); ?>
                                    <button type="submit" class="btn btn--secondary btn--tiny"><?php echo e($flow->is_active ? 'Turn off' : 'Turn on'); ?></button>
                                </form>
                                <form action="<?php echo e(route('portal.ussd-flows.destroy', $flow)); ?>" method="post" style="margin:0;"
                                    onsubmit="return confirm('Delete this flow? Phones using it stop sending until another method is chosen.');">
                                    <?php echo csrf_field(); ?>
                                    <?php echo method_field('DELETE'); ?>
                                    <button type="submit" class="btn btn--danger btn--tiny">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="6" style="text-align:center;padding:2.5rem;color:var(--text-secondary);">
                            No flows yet. Create one when Telesom adds a new transfer code.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/ussd-flows/index.blade.php ENDPATH**/ ?>