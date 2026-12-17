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

<?php if($alerts): ?>
    <div class="card" style="border-left:4px solid #b45309;margin-top:1rem;">
        <strong>Needs attention</strong>
        <ul style="margin:.5rem 0 0;padding-left:1.1rem;">
            <?php $__currentLoopData = $alerts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><?php echo e($a['customer']); ?>: <?php echo e($a['text']); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    </div>
<?php endif; ?>

<h2 style="margin:1.5rem 0 .5rem;">Phones</h2>
<div class="card card--flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Customer</th><th>Phone</th><th>Role</th><th>Status</th><th>Chances left today</th><th>Shillings (*200#)</th><th>Battery</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $phones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($p->appAccount?->username ?? $p->appAccount?->phone ?? '—'); ?></td>
                        <td class="cell-mono"><?php echo e($mask($p->device_id)); ?><?php if($p->sim_count > 1): ?> <span class="cell-sub"><?php echo e($p->sim_count); ?> SIMs</span><?php endif; ?></td>
                        <td><?php echo e($p->exchange_role === 'helper' ? 'Helper' : 'Main'); ?></td>
                        <td>
                            <?php if($fleet->isWorking($p)): ?>
                                <span class="badge badge--ok">Working</span>
                            <?php elseif($p->state() === 'online'): ?>
                                <span class="badge badge--muted">Online, monitor off</span>
                            <?php else: ?>
                                <span class="badge badge--danger">Offline</span>
                            <?php endif; ?>
                            <div class="cell-sub">seen <?php echo e($p->last_seen_at?->diffForHumans() ?? 'never'); ?></div>
                        </td>
                        <td>
                            <?php if($p->chances_limit !== null): ?>
                                <strong><?php echo e($p->chances_left); ?></strong> of <?php echo e($p->chances_limit); ?>

                            <?php else: ?> — <?php endif; ?>
                        </td>
                        <td>
                            <?php if($p->slsh_balance !== null): ?>
                                <?php echo e(number_format((float) $p->slsh_balance)); ?>

                                <div class="cell-sub"><?php echo e($p->slsh_balance_at?->diffForHumans()); ?></div>
                            <?php else: ?> — <?php endif; ?>
                        </td>
                        <td><?php echo e($p->battery_pct !== null ? $p->battery_pct.'%' : '—'); ?><?php if($p->charging): ?> ⚡<?php endif; ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--text-secondary);">No Nasiye Sarif phone has reported yet.</td></tr>
                <?php endif; ?>
            </tbody>
            <?php if($phones->isNotEmpty()): ?>
                <tfoot><tr><td colspan="4"><strong>Chances left today (working phones)</strong></td>
                    <td colspan="3"><strong><?php echo e($phones->filter(fn ($p) => $fleet->isWorking($p))->sum('chances_left')); ?></strong></td></tr></tfoot>
            <?php endif; ?>
        </table>
    </div>
</div>

<h2 style="margin:1.5rem 0 .5rem;">Daily report (14 days)</h2>
<div class="card card--flush">
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>Day</th><th>Customer</th><th>Attempts</th><th>Succeeded</th><th>Dollars exchanged</th><th>Shillings out</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $daily; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $d): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e(\Illuminate\Support\Carbon::parse($d['day'])->format('D d M')); ?></td>
                        <td><?php echo e($d['account']?->username ?? $d['account']?->phone ?? '—'); ?></td>
                        <td><?php echo e($d['attempts']); ?></td>
                        <td><?php echo e($d['success']); ?> <span class="cell-sub"><?php echo e($d['attempts'] ? round($d['success'] * 100 / $d['attempts']) : 0); ?>%</span></td>
                        <td>$<?php echo e(number_format($d['usd'], 2)); ?></td>
                        <td><?php echo e(number_format($d['slsh'])); ?> SLSH</td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-secondary);">No attempts in the last 14 days.</td></tr>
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
            <thead><tr><th>When</th><th>Customer</th><th>Phone</th><th>Amount</th><th>From</th><th>Result</th><th>Telesom reply</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $attempts; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $a): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr>
                        <td><?php echo e($a->attempted_at?->format('d M H:i')); ?></td>
                        <td><?php echo e($a->appAccount?->username ?? $a->appAccount?->phone ?? '—'); ?></td>
                        <td class="cell-mono"><?php echo e($mask($a->device_id)); ?></td>
                        <td>$<?php echo e($a->usd); ?> <div class="cell-sub"><?php echo e(number_format((float) $a->slsh)); ?> SLSH</div></td>
                        <td><?php echo e($a->source === 'job' ? 'Helper job' : 'Own deposit'); ?></td>
                        <td>
                            <span class="badge <?php echo e($badge($a->status)); ?>"><?php echo e($a->status === 'limit' ? 'Daily limit' : ucfirst($a->status)); ?></span>
                        </td>
                        <td class="cell-sub" style="max-width:24rem;white-space:normal;"><?php echo e($a->message ?: '—'); ?></td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="7" style="text-align:center;padding:2rem;color:var(--text-secondary);">No attempts yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/exchange/index.blade.php ENDPATH**/ ?>