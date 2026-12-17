<?php $__env->startSection('title', 'Devices'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $stateBadge = [
        'online' => ['badge--ok', 'Online'],
        'problem' => ['badge--warn', 'Needs attention'],
        'offline' => ['badge--danger', 'Offline'],
        'stopped' => ['badge--muted', 'Monitor stopped'],
    ];
    $filterLabels = [
        'all' => 'All',
        'online' => 'Online',
        'problem' => 'Needs attention',
        'offline' => 'Offline',
        'stopped' => 'Stopped',
        'outdated' => 'Old version',
    ];
    $money = fn ($v) => $v === null ? '—' : '$'.number_format((float) $v, 2);
?>

<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>Devices</h1>
        <p>Live status reported by each phone every 3 minutes. No report for <?php echo e(\App\Models\DeviceStatus::OFFLINE_AFTER_MINUTES); ?> minutes = offline.</p>
    </div>
    <a href="<?php echo e(route('portal.devices.index', ['filter' => $filter])); ?>" class="btn btn--secondary">Refresh</a>
</div>

<div class="stat-grid">
    <div class="stat-card stat-card--ok">
        <div class="stat-value"><?php echo e($counts['online']); ?></div>
        <div class="stat-label">Online</div>
        <div class="stat-delta"><?php echo e($counts['all']); ?> phones reporting</div>
    </div>
    <div class="stat-card stat-card--warn">
        <div class="stat-value"><?php echo e($counts['problem']); ?></div>
        <div class="stat-label">Needs attention</div>
        <div class="stat-delta">Accessibility off, unconfirmed, errors</div>
    </div>
    <div class="stat-card stat-card--danger">
        <div class="stat-value"><?php echo e($counts['offline']); ?></div>
        <div class="stat-label">Offline</div>
        <div class="stat-delta">Monitor was on, then went silent</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo e($counts['outdated']); ?></div>
        <div class="stat-label">Old app version</div>
        <div class="stat-delta">Latest reported: build <?php echo e($latestVersionCode ?: '—'); ?></div>
    </div>
</div>

<div class="device-filters">
    <?php $__currentLoopData = $filterLabels; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $key => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <a href="<?php echo e(route('portal.devices.index', ['filter' => $key])); ?>"
           class="device-filter <?php echo e($filter === $key ? 'active' : ''); ?>"><?php echo e($label); ?> <span><?php echo e($counts[$key]); ?></span></a>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
</div>

<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-devices", "dates" => true, "placeholder" => "Search customer, phone, version, balance, error or date…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="table-wrap">
        <table id="tbl-devices" class="data-table">
            <thead>
                <tr>
                    <th>Customer</th>
                    <th>Status</th>
                    <th>Balance</th>
                    <th>Last transfer</th>
                    <th>Today</th>
                    <th>Last error</th>
                    <th>Phone</th>
                    <th>Last seen</th>
                </tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $devices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $device): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php
                        $account = $device->appAccount;
                        $state = $device->state();
                        [$badgeClass, $badgeLabel] = $stateBadge[$state];
                    ?>
                    <tr>
                        <td>
                            <?php if($account): ?>
                                <a href="<?php echo e(route('portal.customers.show', $account)); ?>"><?php echo e($account->username ?: $account->phone); ?></a>
                                <div class="cell-sub cell-mono"><?php echo e($account->exchange_number ?: $account->phone); ?></div>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo e($badgeClass); ?>"><?php echo e($badgeLabel); ?></span>
                            <div class="cell-sub">
                                <?php if($state === 'problem'): ?>
                                    <?php echo e(implode(' · ', $device->problems())); ?>

                                <?php elseif($device->monitor_running): ?>
                                    <?php echo e($device->mode === 'sms' ? 'SMS mode' : 'Balance loop'); ?><?php echo e($device->ussd_busy ? ' · working' : ''); ?>

                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php echo e($money($device->last_balance)); ?>

                            <?php if($device->last_balance_at): ?>
                                <div class="cell-sub"><?php if (isset($component)) { $__componentOriginal0da8235d2d96274f8680ccda5445231c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0da8235d2d96274f8680ccda5445231c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.date','data' => ['at' => $device->last_balance_at,'relative' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($device->last_balance_at),'relative' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $attributes = $__attributesOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__attributesOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $component = $__componentOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__componentOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($device->last_transfer_at): ?>
                                <?php echo e($money($device->last_transfer_amount)); ?>

                                <?php
                                    $tClass = ['sent' => 'badge--ok', 'unconfirmed' => 'badge--warn', 'failed' => 'badge--danger'][$device->last_transfer_status] ?? 'badge--muted';
                                ?>
                                <span class="badge <?php echo e($tClass); ?>"><?php echo e($device->last_transfer_status); ?></span>
                                <div class="cell-sub"><?php if (isset($component)) { $__componentOriginal0da8235d2d96274f8680ccda5445231c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0da8235d2d96274f8680ccda5445231c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.date','data' => ['at' => $device->last_transfer_at,'relative' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($device->last_transfer_at),'relative' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $attributes = $__attributesOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__attributesOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $component = $__componentOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__componentOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?></div>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($device->last_seen_at?->isToday()): ?>
                                <?php echo e($device->today_sent); ?> sent · <?php echo e($money($device->today_sent_sum)); ?>

                                <div class="cell-sub">
                                    <?php echo e($device->today_deposits); ?> deposits
                                    <?php if($device->today_failed): ?> · <span class="text-danger"><?php echo e($device->today_failed); ?> failed</span><?php endif; ?>
                                    <?php if($device->today_unconfirmed): ?> · <span class="text-warn"><?php echo e($device->today_unconfirmed); ?> unconfirmed</span><?php endif; ?>
                                </div>
                            <?php else: ?>
                                —
                                <div class="cell-sub">No report today</div>
                            <?php endif; ?>
                        </td>
                        <td class="cell-error">
                            <?php if($device->last_error): ?>
                                <span class="<?php echo e($device->hasRecentError() ? 'text-danger' : ''); ?>"><?php echo e($device->last_error); ?></span>
                                <div class="cell-sub"><?php if (isset($component)) { $__componentOriginal0da8235d2d96274f8680ccda5445231c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0da8235d2d96274f8680ccda5445231c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.date','data' => ['at' => $device->last_error_at,'relative' => true]] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($device->last_error_at),'relative' => true]); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $attributes = $__attributesOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__attributesOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $component = $__componentOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__componentOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?></div>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            v<?php echo e($device->app_version ?: '?'); ?>

                            <?php if($device->app_version_code !== null && $device->app_version_code < $latestVersionCode): ?>
                                <span class="badge badge--warn">old</span>
                            <?php endif; ?>
                            <div class="cell-sub">
                                <?php if($device->battery_pct !== null): ?>
                                    Battery <?php echo e($device->battery_pct); ?>%<?php echo e($device->charging ? ' ⚡' : ''); ?>

                                <?php endif; ?>
                                <?php if (! ($device->accessibility_enabled)): ?> · <span class="text-danger">Accessibility off</span><?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <?php if (isset($component)) { $__componentOriginal0da8235d2d96274f8680ccda5445231c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0da8235d2d96274f8680ccda5445231c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.date','data' => ['at' => $device->last_seen_at,'relative' => true,'empty' => 'never']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($device->last_seen_at),'relative' => true,'empty' => 'never']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $attributes = $__attributesOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__attributesOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $component = $__componentOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__componentOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?>
                            <div class="cell-sub"><?php if (isset($component)) { $__componentOriginal0da8235d2d96274f8680ccda5445231c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0da8235d2d96274f8680ccda5445231c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.date','data' => ['at' => $device->last_seen_at,'format' => 'd M H:i']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($device->last_seen_at),'format' => 'd M H:i']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $attributes = $__attributesOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__attributesOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $component = $__componentOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__componentOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?></div>
                            <a href="<?php echo e(route('portal.devices.show', $device)); ?>" class="link-arrow cell-sub">History</a>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:2.5rem;color:var(--text-secondary);">
                            <?php if($filter === 'all'): ?>
                                No phone has reported yet. Phones start reporting after updating to app 1.3.9 or newer.
                            <?php else: ?>
                                No phones in this group.
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/devices/index.blade.php ENDPATH**/ ?>