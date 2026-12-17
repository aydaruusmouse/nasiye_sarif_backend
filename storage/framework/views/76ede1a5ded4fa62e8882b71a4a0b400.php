<?php $__env->startSection('title', 'Device history'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $account = $device->appAccount;
    $money = fn ($v) => $v === null ? '' : '$'.number_format((float) $v, 2);
    $statusClass = ['sent' => 'badge--ok', 'unconfirmed' => 'badge--warn', 'failed' => 'badge--danger'];
?>

<div class="page-header">
    <a href="<?php echo e(route('portal.devices.index')); ?>" class="cell-sub">← Devices</a>
    <h1><?php echo e($account?->username ?: $account?->phone ?: 'Device'); ?></h1>
    <p>
        Exchange <?php echo e($account?->exchange_number ?: '—'); ?> · app v<?php echo e($device->app_version ?: '?'); ?> ·
        last report <?php echo e($device->last_seen_at?->diffForHumans() ?? 'never'); ?>.
        Events made while the phone was offline arrive when it reconnects and are marked “sent late”.
    </p>
</div>

<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => [
        'mode' => 'server', 'dates' => true, 'q' => $q, 'from' => $from, 'to' => $to,
        'placeholder' => 'Search event, status, amount, message or a date (25/11/2026)…',
        'count' => $events->total().($q !== '' || $from !== '' || $to !== '' ? ' found' : ' events'),
    ]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Event</th>
                    <th>Amount</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $events; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $event): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td>
                            <?php echo e($event->occurred_at->format('d M H:i:s')); ?>

                            <?php if($event->wasDelayed()): ?>
                                <div class="cell-sub text-warn">sent late · <?php echo e($event->received_at->format('d M H:i')); ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="<?php echo e($event->type === 'error' ? 'text-danger' : ''); ?>"><?php echo e($typeLabels[$event->type] ?? $event->type); ?></span>
                            <?php if($event->status): ?>
                                <span class="badge <?php echo e($statusClass[$event->status] ?? 'badge--muted'); ?>"><?php echo e($event->status); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo e($money($event->amount)); ?></td>
                        <td class="cell-error"><?php echo e($event->message); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="4" style="text-align:center;padding:2.5rem;color:var(--text-secondary);">
                            <?php if(request()->filled('q') || request()->filled('from') || request()->filled('to')): ?>
                                Nothing matches your search. <a href="<?php echo e(url()->current()); ?>">Show all</a>
                            <?php else: ?>
                                No events yet. They appear after the phone reports a transfer, an error, or a monitor start/stop.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if($events->hasPages()): ?>
    <div class="pagination-bar">
        <?php if($events->onFirstPage()): ?>
            <span>← Newer</span>
        <?php else: ?>
            <a href="<?php echo e($events->previousPageUrl()); ?>">← Newer</a>
        <?php endif; ?>
        <?php if($events->hasMorePages()): ?>
            <a href="<?php echo e($events->nextPageUrl()); ?>">Older →</a>
        <?php else: ?>
            <span>Older →</span>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/devices/show.blade.php ENDPATH**/ ?>