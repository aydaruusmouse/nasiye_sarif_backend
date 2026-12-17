<?php $__env->startSection('title', 'App updates'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-header">
    <h1>App updates</h1>
    <p>Who is offered the published Nasiye Sarif release. A new release starts with <strong>test clients only</strong>;
        when they confirm it works, switch it to <strong>everyone</strong>. Everyone else keeps getting the newest release that is open to everyone. If clients raise a concern, <strong>pause</strong> it — phones then get the previous open release instead; to stop all updates, pause that one too.
        Phones that already installed a release keep it (Android can’t go back to an older version).</p>
</div>

<?php
    $modeLabel = ['testers' => 'Test clients only', 'everyone' => 'Everyone', 'paused' => 'Paused'];
    $modeBadge = ['testers' => 'badge--warn', 'everyone' => 'badge--ok', 'paused' => 'badge--danger'];
?>

<?php if(! $release): ?>
    <div class="card">
        <p style="margin:0;">No release is published. Run <span class="cell-mono">tools/make_update.sh</span> and put
            <span class="cell-mono">latest.json</span> in <span class="cell-mono">license-server/resources/updates/</span>.</p>
    </div>
<?php else: ?>
    <div class="stat-grid">
        <div class="stat-card <?php echo e($mode === 'paused' ? 'stat-card--danger' : ($mode === 'everyone' ? 'stat-card--ok' : 'stat-card--warn')); ?>">
            <div class="stat-value"><?php echo e($release['versionName']); ?></div>
            <div class="stat-label">Published release</div>
            <div class="stat-delta">versionCode <?php echo e($release['versionCode']); ?> · <?php echo e(! empty($release['mandatory']) ? 'mandatory' : 'optional'); ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo e($onRelease); ?> / <?php echo e($total); ?></div>
            <div class="stat-label">Phones on this release</div>
            <div class="stat-delta">from the phones’ last report</div>
        </div>
        <div class="stat-card">
            <div class="stat-value"><?php echo e($testerCount); ?></div>
            <div class="stat-label">Test clients</div>
            <div class="stat-delta">get new releases first</div>
        </div>
    </div>

    <div class="card" style="max-width:860px;">
        <p style="margin-top:0;">
            Offered to: <span class="badge <?php echo e($modeBadge[$mode]); ?>"><?php echo e($modeLabel[$mode]); ?></span>
            <?php if($rollout): ?>
                <span class="cell-sub">since <?php echo e($rollout->updated_at->format('M j, H:i')); ?><?php if($rollout->updatedBy): ?> by <?php echo e($rollout->updatedBy->name); ?><?php endif; ?></span>
            <?php endif; ?>
        </p>
        <p>
            Clients who aren’t test clients get:
            <?php if($everyoneGets !== ''): ?>
                <strong><?php echo e($everyoneGets); ?></strong>
                <?php if($everyoneGets !== $release['versionName']): ?>
                    <span class="cell-sub">(an older release — pause it below in “All releases” to stop all updates)</span>
                <?php endif; ?>
            <?php else: ?>
                <strong>no update</strong>
            <?php endif; ?>
        </p>
        <?php if($rollout?->note): ?>
            <p><strong>Note:</strong> <?php echo e($rollout->note); ?></p>
        <?php endif; ?>
        <?php if(! empty($release['notes'])): ?>
            <p><strong>Release notes:</strong> <?php echo e($release['notes']); ?></p>
        <?php endif; ?>
        <p class="cell-sub">APK: <span class="cell-mono"><?php echo e($release['url']); ?></span>
            <?php if($apkExists): ?> <span class="badge badge--ok">uploaded</span> <?php else: ?> <span class="badge badge--warn">file missing</span> <?php endif; ?>
        </p>
        <?php if($mode === 'testers' && $testerCount === 0): ?>
            <p class="cell-sub"><span class="badge badge--warn">No test clients</span> Nobody gets this release until you mark test clients below.</p>
        <?php endif; ?>

        <form action="<?php echo e(route('portal.app-updates.mode')); ?>" method="post" style="margin:0;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="version_code" value="<?php echo e($release['versionCode']); ?>">
            <div class="field">
                <label for="note">Note (optional)</label>
                <input id="note" type="text" name="note" maxlength="255" placeholder="Testing with 3 clients / Clients report balance check not working">
            </div>
            <div class="btn-row">
                <?php if($mode !== 'testers'): ?>
                    <button type="submit" name="mode" value="testers" class="btn btn--secondary"
                        onclick="return confirm('Offer <?php echo e($release['versionName']); ?> to test clients only?');">Test clients only</button>
                <?php endif; ?>
                <?php if($mode !== 'everyone'): ?>
                    <button type="submit" name="mode" value="everyone" class="btn btn--primary"
                        onclick="return confirm('Offer <?php echo e($release['versionName']); ?> to every phone?');">Release to everyone</button>
                <?php endif; ?>
                <?php if($mode !== 'paused'): ?>
                    <button type="submit" name="mode" value="paused" class="btn btn--danger"
                        onclick="return confirm('Pause <?php echo e($release['versionName']); ?>? No phone will be offered it.');">Pause</button>
                <?php endif; ?>
            </div>
        </form>
    </div>
<?php endif; ?>

<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-releases", "dates" => true, "placeholder" => "Search version, note, mode or date…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="table-wrap">
        <table id="tbl-releases" class="data-table">
            <thead><tr><th>All releases</th><th>Offered to</th><th>Note</th><th>APK</th><th style="width:22rem;"></th></tr></thead>
            <tbody>
                <?php $__currentLoopData = $allReleases; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr>
                        <td><?php echo e($r['release']['versionName']); ?> <span class="cell-sub">(<?php echo e($code); ?>)</span></td>
                        <td>
                            <span class="badge <?php echo e($modeBadge[$r['mode']]); ?>"><?php echo e($modeLabel[$r['mode']]); ?></span>
                            <?php if($r['rollout']): ?>
                                <div class="cell-sub"><?php if (isset($component)) { $__componentOriginal0da8235d2d96274f8680ccda5445231c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0da8235d2d96274f8680ccda5445231c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.date','data' => ['at' => $r['rollout']->updated_at,'format' => 'M j, H:i']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($r['rollout']->updated_at),'format' => 'M j, H:i']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $attributes = $__attributesOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__attributesOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $component = $__componentOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__componentOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?><?php if($r['rollout']->updatedBy): ?> · <?php echo e($r['rollout']->updatedBy->name); ?><?php endif; ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?php echo e($r['rollout']?->note ?: '—'); ?></td>
                        <td><?php if($r['apkExists']): ?> <span class="badge badge--ok">uploaded</span> <?php else: ?> <span class="badge badge--warn">missing</span> <?php endif; ?></td>
                        <td class="cell-actions">
                            <form action="<?php echo e(route('portal.app-updates.mode')); ?>" method="post" style="margin:0;">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="version_code" value="<?php echo e($code); ?>">
                                <div class="btn-row" style="margin:0;">
                                    <?php $__currentLoopData = ['testers' => 'Test clients', 'everyone' => 'Everyone', 'paused' => 'Pause']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m => $label): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php if($r['mode'] !== $m): ?>
                                            <button type="submit" name="mode" value="<?php echo e($m); ?>" class="btn <?php echo e($m === 'paused' ? 'btn--danger' : 'btn--secondary'); ?> btn--tiny"
                                                onclick="return confirm('<?php echo e($r['release']['versionName']); ?>: <?php echo e($modeLabel[$m]); ?>?');"><?php echo e($label); ?></button>
                                        <?php endif; ?>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-update-customers", "placeholder" => "Search customer, phone, app version…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="table-wrap">
        <table id="tbl-update-customers" class="data-table">
            <thead>
                <tr><th>Customer</th><th>Phone</th><th>App on their phone</th><th>Offered</th><th>Test client</th><th style="width:10rem;"></th></tr>
            </thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $customers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <?php $dev = $customerVersion->get($c->id); ?>
                    <tr>
                        <td><?php echo e($c->username ?: '—'); ?><?php if($c->exchange_number): ?> <span class="cell-sub">#<?php echo e($c->exchange_number); ?></span><?php endif; ?></td>
                        <td class="cell-mono"><?php echo e($c->phone); ?></td>
                        <td>
                            <?php if($dev): ?>
                                <?php echo e($dev->app_version); ?>

                                <?php if($c->update_tester && $dev->app_version_code < 25): ?>
                                    <div class="cell-sub">older app: recognised by its network while Nasiye Sarif is on</div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="cell-sub">—</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php $offer = $offeredTo[$c->id] ?? ''; ?>
                            <?php if($offer === ''): ?>
                                <span class="cell-sub">nothing</span>
                            <?php elseif($dev && $offer === $dev->app_version): ?>
                                <span class="cell-sub"><?php echo e($offer); ?> (has it)</span>
                            <?php else: ?>
                                <?php echo e($offer); ?>

                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($c->update_tester): ?>
                                <span class="badge badge--warn">Test client</span>
                            <?php else: ?>
                                <span class="badge badge--muted">No</span>
                            <?php endif; ?>
                        </td>
                        <td class="cell-actions">
                            <form action="<?php echo e(route('portal.app-updates.tester', $c)); ?>" method="post" style="margin:0;">
                                <?php echo csrf_field(); ?>
                                <button type="submit" class="btn btn--secondary btn--tiny"><?php echo e($c->update_tester ? 'Remove' : 'Make test client'); ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="6" style="text-align:center;padding:2rem;color:var(--text-secondary);">No customers yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card card--flush">
    <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-app-versions", "compact" => true, "placeholder" => "Search version…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <div class="table-wrap">
        <table id="tbl-app-versions" class="data-table">
            <thead><tr><th>App version on phones</th><th>Phones</th></tr></thead>
            <tbody>
                <?php $__empty_1 = true; $__currentLoopData = $byVersion; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $code => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <tr><td><?php echo e($v['name'] ?: '—'); ?> <span class="cell-sub">(<?php echo e($code); ?>)</span></td><td><?php echo e($v['count']); ?></td></tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <tr><td colspan="2" style="text-align:center;padding:2rem;color:var(--text-secondary);">No phone has reported its version yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/app-updates/index.blade.php ENDPATH**/ ?>