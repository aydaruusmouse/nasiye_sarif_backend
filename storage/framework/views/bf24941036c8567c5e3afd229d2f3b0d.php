<?php
    $updateRoute = $updateRoute ?? 'portal.customers.update';
    $includeAgent = $includeAgent ?? false;
    $agents = $agents ?? collect();
    $open = session('open_edit') === 'customer';
    $editId = session('edit_customer_id');
    $formAction = $editId ? route($updateRoute, $editId) : '#';
?>
<div id="modal-edit-customer" class="modal-backdrop<?php echo e($open ? ' is-open' : ''); ?>" role="dialog" aria-modal="true" aria-labelledby="modal-edit-customer-title">
    <div class="modal-card">
        <div class="modal-head">
            <div>
                <h2 id="modal-edit-customer-title">Edit customer</h2>
                <p>Update username, exchange number, phone, and password. License key is unchanged.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
        </div>
        <form id="form-edit-customer" method="post" action="<?php echo e($formAction); ?>" data-turbo="false">
            <?php echo csrf_field(); ?>
            <?php echo method_field('PUT'); ?>
            <div class="form-grid form-grid--2">
                <div class="field">
                    <label for="edit_username">Username</label>
                    <input id="edit_username" type="text" name="username" data-edit-field="username" value="<?php echo e(old('username')); ?>" required minlength="3" maxlength="64" autocomplete="off">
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
                    <label for="edit_exchange_number">Exchange number</label>
                    <input id="edit_exchange_number" type="text" name="exchange_number" data-edit-field="exchange_number" value="<?php echo e(old('exchange_number')); ?>" required inputmode="numeric" pattern="[0-9]{3,20}" minlength="3" maxlength="20" title="Digits only: the number dialed in *277*" autocomplete="off">
                    <p class="hint">Digits only. Phones use the new number within a few minutes.</p>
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
                    <label for="edit_phone">Phone number</label>
                    <input id="edit_phone" type="text" name="phone" data-edit-field="phone" value="<?php echo e(old('phone')); ?>" required autocomplete="off">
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
                    <label for="edit_password">App password</label>
                    <input id="edit_password" type="text" name="password" autocomplete="new-password" placeholder="Leave blank to keep current">
                    <p class="hint">Only fill this to set a new app password.</p>
                </div>
            </div>
            <?php if($includeAgent): ?>
            <div class="field">
                <label for="edit_agent_id">Agent mark</label>
                <select id="edit_agent_id" name="agent_id" data-edit-field="agent_id">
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
                <button type="submit" class="btn btn--primary">Save changes</button>
                <button type="button" class="btn btn--secondary" data-close-modal>Cancel</button>
            </div>
        </form>
    </div>
</div>
<?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/partials/modal-edit-customer.blade.php ENDPATH**/ ?>