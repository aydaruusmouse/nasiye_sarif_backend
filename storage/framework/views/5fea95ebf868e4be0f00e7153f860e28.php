<?php
    $editing = session('open_edit') === 'agent';
    $open = ! $editing && ($errors->any() || request()->boolean('new'));
?>
<div id="modal-new-agent" class="modal-backdrop<?php echo e($open ? ' is-open' : ''); ?>" role="dialog" aria-modal="true" aria-labelledby="modal-new-agent-title">
    <div class="modal-card">
        <div class="modal-head">
            <div>
                <h2 id="modal-new-agent-title">New agent</h2>
                <p>Creates a portal login. Customers they register are marked to their unique code.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal aria-label="Close">&times;</button>
        </div>
        <form method="post" action="<?php echo e(route('portal.agents.store')); ?>" data-turbo="false">
            <?php echo csrf_field(); ?>
            <div class="field">
                <label for="name">Full name</label>
                <input id="name" type="text" name="name" value="<?php echo e(old('name')); ?>" required autocomplete="name" placeholder="Agent name">
                <?php $__errorArgs = ['name'];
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
            <div class="form-grid form-grid--2">
                <div class="field">
                    <label for="phone">Phone number</label>
                    <input id="phone" type="text" name="phone" value="<?php echo e(old('phone')); ?>" required placeholder="252634000111" autocomplete="off">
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
                    <label for="email">Portal email</label>
                    <input id="email" type="email" name="email" value="<?php echo e(old('email')); ?>" required autocomplete="username" placeholder="agent@example.com">
                    <?php $__errorArgs = ['email'];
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
            <div class="field">
                <label for="exchange_commission">Exchange commission (%)</label>
                <input id="exchange_commission" type="number" name="exchange_commission"
                    value="<?php echo e(old('exchange_commission', '0')); ?>" min="0" max="100" step="0.01" inputmode="decimal" placeholder="e.g. 2.50">
                <p class="hint">Percent taken as exchange commission for this agent (0–100).</p>
                <?php $__errorArgs = ['exchange_commission'];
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
                <label for="password">Portal password</label>
                <input id="password" type="text" name="password" value="<?php echo e(old('password')); ?>" required autocomplete="new-password" placeholder="Min. 6 characters">
                <p class="hint">They sign in at <span class="cell-mono">/agent/login</span> — not the Android app.</p>
                <?php $__errorArgs = ['password'];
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
            <div class="btn-row" style="margin-top:1.25rem;">
                <button type="submit" class="btn btn--primary">Register agent</button>
                <button type="button" class="btn btn--secondary" data-close-modal>Cancel</button>
            </div>
        </form>
    </div>
</div>
<?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/partials/modal-new-agent.blade.php ENDPATH**/ ?>