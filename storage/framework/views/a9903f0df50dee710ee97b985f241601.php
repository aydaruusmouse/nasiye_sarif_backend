<?php
    $action = $action ?? route('portal.customers.store');
    $includeAgent = $includeAgent ?? false;
    $agents = $agents ?? collect();
    $editing = session('open_edit') === 'customer';
    $open = ! $editing && ($errors->any() || request()->boolean('new'));
?>
<div id="modal-new-customer" class="modal-backdrop<?php echo e($open ? ' is-open' : ''); ?>" role="dialog" aria-modal="true" aria-labelledby="modal-new-customer-title">
    <div class="modal-card">
        <div class="modal-head">
            <div>
                <h2 id="modal-new-customer-title">New customer</h2>
                <p>Creates one app account and one license key. Copy the key from the next screen.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
        </div>
        <form method="post" action="<?php echo e($action); ?>" data-turbo="false">
            <?php echo csrf_field(); ?>
            <div class="form-grid form-grid--2">
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" type="text" name="username" value="<?php echo e(old('username')); ?>" required minlength="3" maxlength="64" autocomplete="off" placeholder="e.g. ali.hassan">
                    <?php $__errorArgs = ['username'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="error"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="field">
                    <label for="exchange_number">Exchange number</label>
                    <input id="exchange_number" type="text" name="exchange_number" value="<?php echo e(old('exchange_number')); ?>" required inputmode="numeric" pattern="[0-9]{3,20}" minlength="3" maxlength="20" title="Digits only: the number dialed in *277*" autocomplete="off" placeholder="e.g. 355144">
                    <p class="hint">Digits only. The app dials it as the exchanger: *277*<em>this number</em>*amount#</p>
                    <?php $__errorArgs = ['exchange_number'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="error"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
            </div>
            <div class="form-grid form-grid--2">
                <div class="field">
                    <label for="phone">Phone number</label>
                    <input id="phone" type="text" name="phone" value="<?php echo e(old('phone')); ?>" required placeholder="252634000111" autocomplete="off">
                    <p class="hint">Digits only, same format the customer enters in the app.</p>
                    <?php $__errorArgs = ['phone'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
                        <p class="error"><?php echo e($message); ?></p>
                    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
                </div>
                <div class="field">
                    <label for="password">App password</label>
                    <input id="password" type="text" name="password" value="<?php echo e(old('password')); ?>" required autocomplete="new-password" placeholder="Min. 6 characters">
                </div>
            </div>
            <div class="field">
                <label for="label">License label <span style="font-weight:400;color:var(--text-secondary);">(optional)</span></label>
                <input id="label" type="text" name="label" value="<?php echo e(old('label')); ?>" placeholder="e.g. Monthly plan — Ali">
            </div>
            <div class="form-grid form-grid--2">
                <div class="field">
                    <label for="max_activations">Max devices</label>
                    <input id="max_activations" type="number" name="max_activations" value="<?php echo e(old('max_activations', 1)); ?>" min="1" max="99" required>
                </div>
                <div class="field">
                    <label for="expires_at">Expires <span style="font-weight:400;color:var(--text-secondary);">(optional)</span></label>
                    <input id="expires_at" type="date" name="expires_at" value="<?php echo e(old('expires_at')); ?>">
                    <p class="hint">Leave empty for no expiry date.</p>
                </div>
            </div>
            <?php if($includeAgent): ?>
            <div class="field">
                <label for="agent_id">Agent mark <span style="font-weight:400;color:var(--text-secondary);">(optional)</span></label>
                <select id="agent_id" name="agent_id">
                    <option value="">No agent — admin sale</option>
                    <?php $__currentLoopData = $agents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $agent): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($agent->id); ?>" <?php if((string) old('agent_id') === (string) $agent->id): echo 'selected'; endif; ?>>
                            <?php echo e($agent->name); ?> (<?php echo e($agent->code); ?>)<?php echo e(empty($agent->is_active) ? ' — disabled' : ''); ?>

                        </option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <?php endif; ?>
            <div class="btn-row" style="margin-top:1.25rem;">
                <button type="submit" class="btn btn--primary">Create customer</button>
                <button type="button" class="btn btn--secondary" data-close-modal>Cancel</button>
            </div>
        </form>
    </div>
</div>
<?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/partials/modal-new-customer.blade.php ENDPATH**/ ?>