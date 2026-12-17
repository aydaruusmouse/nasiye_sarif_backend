<?php $__env->startSection('title', 'Customer '.$customer->phone); ?>

<?php $__env->startSection('content'); ?>
<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:1rem;">
    <div>
    <h1>Customer</h1>
    <p>Phone <strong style="color:var(--text);font-weight:700;"><?php echo e($customer->phone); ?></strong>
        <?php if($customer->username): ?>
            · Username <strong style="color:var(--text);"><?php echo e($customer->username); ?></strong>
        <?php endif; ?>
        <?php if($customer->exchange_number): ?>
            · Exchange <span class="cell-mono"><?php echo e($customer->exchange_number); ?></span>
        <?php endif; ?>
        · ID <span class="cell-mono">#<?php echo e($customer->id); ?></span>
        <?php if($customer->agent): ?>
            · Marked by <a href="<?php echo e(route('portal.agents.show', $customer->agent)); ?>"><?php echo e($customer->agent->name); ?></a>
            <span class="badge badge--muted"><?php echo e($customer->agent->code); ?></span>
        <?php endif; ?>
    </p>
    </div>
    <button type="button" class="btn btn--secondary btn--tiny"
        data-open-modal="modal-edit-customer"
        data-edit-action="<?php echo e(route('portal.customers.update', $customer)); ?>"
        data-username="<?php echo e($customer->username); ?>"
        data-exchange_number="<?php echo e($customer->exchange_number); ?>"
        data-phone="<?php echo e($customer->phone); ?>"
        data-agent_id="<?php echo e($customer->agent_id); ?>">Edit customer</button>
</div>

<?php if(session('plain_license_key')): ?>
    <div class="flash flash--warn" style="margin-bottom:1.5rem;">
        <strong style="display:block;margin-bottom:0.75rem;font-size:0.95rem;">Share with the customer once</strong>
        <div class="secret-box" style="margin-top:0;background:#fffbeb;border-style:solid;">
            <div style="margin-bottom:0.5rem;"><strong>License key</strong></div>
            <?php echo e(session('plain_license_key')); ?>

            <?php if(session('plain_password')): ?>
                <div style="margin:1rem 0 0.5rem;"><strong>App password</strong></div>
                <?php echo e(session('plain_password')); ?>

            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="card">
    <h2 style="margin:0 0 1rem;font-size:1.05rem;font-weight:700;">Licenses</h2>
    <?php $__empty_1 = true; $__currentLoopData = $customer->licenses; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $license): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <div class="license-block">
            <div class="license-title">
                #<?php echo e($license->id); ?>

                <?php if($license->label): ?>
                    — <?php echo e($license->label); ?>

                <?php endif; ?>
                <?php if($license->isRevoked()): ?>
                    <span class="badge" style="background:var(--danger-bg);color:#b91c1c;margin-left:0.35rem;">Revoked</span>
                <?php elseif($license->isExpired()): ?>
                    <span class="badge" style="background:#fff7ed;color:#c2410c;margin-left:0.35rem;">Expired</span>
                <?php else: ?>
                    <span class="badge badge--ok" style="margin-left:0.35rem;">Active</span>
                <?php endif; ?>
            </div>
            <p class="hint" style="margin:0;">
                Max devices: <?php echo e($license->max_activations); ?>

                · Activations used: <?php echo e($license->activations_count); ?>

                · Expires: <?php echo e($license->expires_at?->format('Y-m-d') ?? 'Never'); ?>

                · Remaining: <?php echo e($license->remainingDaysLabel()); ?>

                <?php if($license->revoked_at): ?>
                    · Revoked at <?php echo e($license->revoked_at->format('Y-m-d H:i')); ?>

                <?php endif; ?>
            </p>
            <?php if($license->activations->isNotEmpty()): ?>
                <ul class="hint" style="margin:0.5rem 0 0;padding-left:1.1rem;">
                    <?php $__currentLoopData = $license->activations; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $activation): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <li style="margin-bottom:0.25rem;">
                            Device <span class="cell-mono"><?php echo e(Str::limit($activation->device_id, 20)); ?></span>
                            · first login <?php echo e($activation->activated_at?->format('Y-m-d H:i') ?? '—'); ?>

                            · app <?php echo e($activation->app_version ? 'v'.$activation->app_version.($activation->app_version_code ? ' ('.$activation->app_version_code.')' : '') : '—'); ?>

                            <?php if($activation->app_version_reported_at): ?>
                                <span title="Last reported <?php echo e($activation->app_version_reported_at->format('Y-m-d H:i')); ?>">· seen <?php echo e($activation->app_version_reported_at->diffForHumans()); ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </ul>
            <?php endif; ?>
            <form action="<?php echo e(route('portal.licenses.max-devices', $license)); ?>" method="post" style="margin-top:0.65rem;display:flex;gap:0.5rem;align-items:flex-end;flex-wrap:wrap;">
                <?php echo csrf_field(); ?>
                <div class="field" style="margin:0;max-width:10rem;">
                    <label for="max_activations_<?php echo e($license->id); ?>">Max devices</label>
                    <input id="max_activations_<?php echo e($license->id); ?>" type="number" name="max_activations" min="<?php echo e(max(1, $license->activations_count)); ?>" max="99" value="<?php echo e(old('max_activations', $license->max_activations)); ?>" required>
                </div>
                <button type="submit" class="btn btn--secondary">Save</button>
                <span class="hint" style="margin:0;">1 main phone + every helper phone.</span>
            </form>
            <?php $__errorArgs = ['max_activations'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                <p class="error"><?php echo e($message); ?></p>
            <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            <?php if($license->activations_count >= $license->max_activations): ?>
                <p class="hint" style="margin:0.65rem 0 0;color:#b45309;">
                    Activation limit reached — customer cannot sign in on another phone until you reset devices or raise max devices.
                </p>
                <form action="<?php echo e(route('portal.licenses.reset-activations', $license)); ?>" method="post" style="margin-top:0.65rem;" onsubmit="return confirm('Clear all device slots for this license? Customer can sign in again after reinstall.');">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn btn--secondary">Reset device activations</button>
                </form>
            <?php endif; ?>
            <?php if(!$license->isUsable()): ?>
                <form action="<?php echo e(route('portal.licenses.activate', $license)); ?>" method="post" style="margin-top:0.85rem;">
                    <?php echo csrf_field(); ?>
                    <div class="field" style="max-width:16rem;margin-bottom:0.75rem;">
                        <label for="expires_at_<?php echo e($license->id); ?>">New expiry <span style="font-weight:400;color:var(--text-secondary);">(optional)</span></label>
                        <input id="expires_at_<?php echo e($license->id); ?>" type="date" name="expires_at" min="<?php echo e(now()->format('Y-m-d')); ?>" value="<?php echo e(old('expires_at')); ?>">
                        <p class="hint">Leave empty to extend 30 days from today. Customer keeps the same license key.</p>
                    </div>
                    <button type="submit" class="btn btn--primary">Reactivate license</button>
                </form>
            <?php else: ?>
                <form action="<?php echo e(route('portal.licenses.extend', $license)); ?>" method="post" style="margin-top:0.85rem;">
                    <?php echo csrf_field(); ?>
                    <div class="field" style="max-width:16rem;margin-bottom:0.75rem;">
                        <label for="extend_at_<?php echo e($license->id); ?>">Change expiry</label>
                        <input id="extend_at_<?php echo e($license->id); ?>" type="date" name="expires_at" required
                            min="<?php echo e(now()->addDay()->format('Y-m-d')); ?>" value="<?php echo e(old('expires_at', $license->expires_at?->format('Y-m-d'))); ?>">
                        <p class="hint">The customer stays signed in; the app shows the new date within minutes.</p>
                        <?php $__errorArgs = ['expires_at'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                    </div>
                    <button type="submit" class="btn btn--primary">Save expiry</button>
                </form>
                <form action="<?php echo e(route('portal.licenses.revoke', $license)); ?>" method="post" style="margin-top:0.85rem;" onsubmit="return confirm('Revoke this license? The phone stops and signs out within a few minutes once it is online.');">
                    <?php echo csrf_field(); ?>
                    <button type="submit" class="btn btn--danger">Revoke license</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <p class="hint" style="margin:0;">No licenses linked to this account.</p>
    <?php endif; ?>
</div>

<?php if(isset($usageSummaries)): ?>
<div class="card" style="margin-top:1.5rem;">
    <h2 style="margin:0 0 1rem;font-size:1.05rem;font-weight:700;">Monthly usage (from app)</h2>
    <p class="hint" style="margin:0 0 1rem;">Synced when the customer signs in online (or logs out). Days = distinct days the app ran; transfers = successful send-money USSD runs.</p>
    <?php if($usageSummaries->isNotEmpty()): ?>
    <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-usage", "compact" => true, "dates" => true, "placeholder" => "Search month, amount or sync date…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <table id="tbl-usage" style="width:100%;border-collapse:collapse;font-size:0.9rem;">
        <thead>
            <tr style="text-align:left;border-bottom:1px solid var(--border);">
                <th style="padding:0.5rem 0;">Month</th>
                <th style="padding:0.5rem 0;">Days active</th>
                <th style="padding:0.5rem 0;">Transfers</th>
                <th style="padding:0.5rem 0;">Total amount</th>
                <th style="padding:0.5rem 0;">Last sync</th>
            </tr>
        </thead>
        <tbody>
            <?php $__currentLoopData = $usageSummaries; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr style="border-bottom:1px solid var(--border);">
                    <td style="padding:0.55rem 0;"><?php echo e($row->period); ?></td>
                    <td style="padding:0.55rem 0;"><?php echo e($row->days_active); ?></td>
                    <td style="padding:0.55rem 0;"><?php echo e($row->transfer_count); ?></td>
                    <td style="padding:0.55rem 0;"><?php echo e(number_format($row->transfer_sum, 2)); ?></td>
                    <td style="padding:0.55rem 0;" class="hint"><?php if (isset($component)) { $__componentOriginal0da8235d2d96274f8680ccda5445231c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0da8235d2d96274f8680ccda5445231c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.date','data' => ['at' => $row->last_synced_at,'format' => 'Y-m-d H:i','empty' => '—']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row->last_synced_at),'format' => 'Y-m-d H:i','empty' => '—']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $attributes = $__attributesOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__attributesOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal0da8235d2d96274f8680ccda5445231c)): ?>
<?php $component = $__componentOriginal0da8235d2d96274f8680ccda5445231c; ?>
<?php unset($__componentOriginal0da8235d2d96274f8680ccda5445231c); ?>
<?php endif; ?></td>
                </tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody>
    </table>
    <?php else: ?>
    <p class="hint" style="margin:0;">No usage synced yet. Customer must sign in with the <strong>new app build</strong> while online. After login, this table shows at least 1 active day for the current month.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="btn-row">
    <a href="<?php echo e(route('portal.customers.index')); ?>" class="btn btn--secondary">← All customers</a>
    <a href="<?php echo e(route('portal.customers.index', ['new' => 1])); ?>" class="btn btn--primary">+ Another customer</a>
</div>

<?php echo $__env->make('portal.partials.modal-edit-customer', [
    'updateRoute' => 'portal.customers.update',
    'includeAgent' => true,
    'agents' => $agents,
], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/customers/show.blade.php ENDPATH**/ ?>