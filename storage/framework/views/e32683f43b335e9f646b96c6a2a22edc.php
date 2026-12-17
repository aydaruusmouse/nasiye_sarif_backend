<?php $__env->startSection('title', 'Exchange'); ?>

<?php
    $badge = fn (string $s) => match ($s) {
        'success', 'done' => 'badge--ok',
        'pending', 'claimed' => 'badge--muted',
        default => 'badge--danger',
    };
    $mask = fn (?string $d) => $d ? '•••'.substr($d, -4) : '—';
?>

<?php $__env->startSection('content'); ?>
<div class="page-header">
    <h1>Exchange</h1>
    <p>Nasiye Sarif phones dial <span class="cell-mono">*277*exchanger*shillings#</span> for each 898 deposit.
        Every attempt uses one of the SIM's daily chances. When they are used up, the deposit goes to a helper
        phone on the same account. Waiting for a helper: <strong><?php echo e($openJobs); ?></strong>.</p>
</div>

<h2 style="margin:1.5rem 0 .5rem;">Today per phone</h2>
<div class="card card--flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Customer</th><th>Phone</th><th>Attempts today</th><th>Succeeded</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $todayByDevice; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($row->appAccount?->username ?? $row->appAccount?->phone ?? '—'); ?></td>
                        <td class="cell-mono"><?php echo e($mask($row->device_id)); ?></td>
                        <td><?php echo e($row->used); ?></td>
                        <td><?php echo e((int) $row->ok); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="4" style="text-align:center;padding:2rem;color:var(--text-secondary);">No attempts today.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<h2 style="margin:1.5rem 0 .5rem;">Handed to helper phones</h2>
<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-exchange-jobs", "placeholder" => "Search customer, status, amount…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="table-wrap">
        <table id="tbl-exchange-jobs" class="data-table">
            <thead><tr><th>Handed over</th><th>Customer</th><th>Amount</th><th>Main → Helper</th><th>Tries</th><th>Status</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $jobs; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $job): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($job->created_at?->format('d M H:i')); ?></td>
                        <td><?php echo e($job->appAccount?->username ?? $job->appAccount?->phone ?? '—'); ?></td>
                        <td>$<?php echo e($job->usd); ?> <div class="cell-sub"><?php echo e(number_format((float) $job->slsh)); ?> SLSH @ <?php echo e(number_format((float) $job->rate)); ?></div></td>
                        <td class="cell-mono"><?php echo e($mask($job->main_device_id)); ?> → <?php echo e($mask($job->helper_device_id)); ?></td>
                        <td><?php echo e($job->tries); ?></td>
                        <td>
                            <span class="badge <?php echo e($badge($job->status)); ?>"><?php echo e(ucfirst($job->status)); ?></span>
                            <?php if($job->message): ?><div class="cell-sub"><?php echo e($job->message); ?></div><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-secondary);">Nothing handed over yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<h2 style="margin:1.5rem 0 .5rem;">All *277* attempts</h2>
<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-exchange-attempts", "placeholder" => "Search customer, status, amount…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="table-wrap">
        <table id="tbl-exchange-attempts" class="data-table">
            <thead><tr><th>When</th><th>Customer</th><th>Phone</th><th>Amount</th><th>From</th><th>Result</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $attempts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($a->attempted_at?->format('d M H:i')); ?></td>
                        <td><?php echo e($a->appAccount?->username ?? $a->appAccount?->phone ?? '—'); ?></td>
                        <td class="cell-mono"><?php echo e($mask($a->device_id)); ?></td>
                        <td>$<?php echo e($a->usd); ?> <div class="cell-sub"><?php echo e(number_format((float) $a->slsh)); ?> SLSH</div></td>
                        <td><?php echo e($a->source === 'job' ? 'Helper job' : 'Own deposit'); ?></td>
                        <td>
                            <span class="badge <?php echo e($badge($a->status)); ?>"><?php echo e(ucfirst($a->status)); ?></span>
                            <?php if($a->message): ?><div class="cell-sub"><?php echo e($a->message); ?></div><?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-secondary);">No attempts yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/exchange/index.blade.php ENDPATH**/ ?>