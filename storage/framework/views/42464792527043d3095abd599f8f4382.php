<?php $__env->startSection('title', $flow->exists ? 'Edit flow' : 'New flow'); ?>

<?php $__env->startSection('content'); ?>
<?php
    $steps = old('steps', $flow->steps ?? []);
    $types = \App\Models\UssdFlow::STEP_TYPES;
?>
<div class="page-header">
    <a href="<?php echo e(route('portal.ussd-flows.index')); ?>" class="cell-sub">← USSD flows</a>
    <h1><?php echo e($flow->exists ? 'Edit “'.$flow->name.'”' : 'New USSD flow'); ?></h1>
    <p>Steps run in order on the phone. Placeholders: <span class="cell-mono">{RECIPIENT}</span> (number the
        customer enters), <span class="cell-mono">{AMOUNT}</span> (amount to send), <span class="cell-mono">{PIN}</span>
        (PIN1), <span class="cell-mono">{PIN2}</span> or <span class="cell-mono">{BANK_PIN}</span> (the same second PIN, e.g. the bank PIN).
        Step 1 dials the code; step 2 is the PIN its popup asks for.</p>
</div>

<form method="post" action="<?php echo e($flow->exists ? route('portal.ussd-flows.update', $flow) : route('portal.ussd-flows.store')); ?>" id="flow-form">
    <?php echo csrf_field(); ?>
    <?php if($flow->exists): ?>
        <?php echo method_field('PUT'); ?>
    <?php endif; ?>

    <div class="card" style="max-width:860px;">
        <div class="form-grid form-grid--2">
            <div class="field">
                <label for="name">Name (shown in the app)</label>
                <input id="name" type="text" name="name" value="<?php echo e(old('name', $flow->name)); ?>" required maxlength="60" placeholder="Merchant payment">
                <?php $__errorArgs = ['name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
            <div class="field">
                <label for="key">Key</label>
                <?php if($flow->exists): ?>
                    <input id="key" type="text" value="<?php echo e($flow->key); ?>" disabled>
                    <p class="hint">Fixed — phones remember the flow by it.</p>
                <?php else: ?>
                    <input id="key" type="text" name="key" value="<?php echo e(old('key')); ?>" required maxlength="40" placeholder="merchant" autocomplete="off">
                    <p class="hint">Lower-case, no spaces. Can’t be changed later.</p>
                <?php endif; ?>
                <?php $__errorArgs = ['key'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
        </div>
        <div class="field">
            <label for="description">Description (optional)</label>
            <input id="description" type="text" name="description" value="<?php echo e(old('description', $flow->description)); ?>" maxlength="255" placeholder="Pay a ZAAD merchant number">
        </div>

        <h3 style="margin:1.5rem 0 0.5rem;">Steps</h3>
        <?php $__errorArgs = ['steps'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
        <div id="steps"></div>
        <div class="btn-row" style="margin-top:0.5rem;">
            <button type="button" class="btn btn--secondary btn--tiny" id="add-step">+ Add step</button>
            <?php if (! ($flow->exists)): ?>
                <button type="button" class="btn btn--secondary btn--tiny" id="load-merchant">Load merchant example</button>
                <button type="button" class="btn btn--secondary btn--tiny" id="load-bank">Load bank transfer example</button>
            <?php endif; ?>
        </div>
        <div class="field" style="margin-top:1rem;">
            <label>What the phone runs</label>
            <pre id="preview" class="secret-box cell-mono" style="white-space:pre-wrap;margin:0;"></pre>
        </div>

        <div class="form-grid form-grid--2" style="margin-top:1rem;">
            <div class="field">
                <label for="recipient_label">Recipient field label</label>
                <input id="recipient_label" type="text" name="recipient_label" value="<?php echo e(old('recipient_label', $flow->recipient_label)); ?>" maxlength="40" placeholder="Merchant number">
                <p class="hint">Shown in the app when a step uses {RECIPIENT}.</p>
            </div>
            <div class="field">
                <label for="pin2_label">PIN2 field label</label>
                <input id="pin2_label" type="text" name="pin2_label" value="<?php echo e(old('pin2_label', $flow->pin2_label)); ?>" maxlength="40" placeholder="PIN2">
                <p class="hint">Shown when a step uses PIN2 / {BANK_PIN}, e.g. “Bank PIN”.</p>
            </div>
        </div>

        <h3 style="margin:1.5rem 0 0.5rem;">Confirmation</h3>
        <p class="hint" style="margin-top:0;">A transfer only counts as sent when one of these phrases shows (one per line, any case).
            Leave empty to use the app’s built-in Telesom receipt words (“u dirtay”, “ku shubtey” …). If nothing matches,
            the transfer is marked “not confirmed” and never re-sent.</p>
        <div class="form-grid form-grid--2">
            <div class="field">
                <label for="success_words">Success screen words</label>
                <textarea id="success_words" name="success_words" rows="3" placeholder="ayaad u dirtay"><?php echo e(old('success_words', $flow->success_words)); ?></textarea>
            </div>
            <div class="field">
                <label for="sms_words">898 receipt SMS words</label>
                <textarea id="sms_words" name="sms_words" rows="3" placeholder="ayaad u dirtay"><?php echo e(old('sms_words', $flow->sms_words)); ?></textarea>
                <?php $__errorArgs = ['sms_words'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="error"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            </div>
        </div>
        <div class="field">
            <label for="limit_words">Daily limit words (optional)</label>
            <textarea id="limit_words" name="limit_words" rows="2" placeholder="words Telesom shows when the SIM reached today's limit"><?php echo e(old('limit_words', $flow->limit_words)); ?></textarea>
            <p class="hint">Seen on the reply → the phone stops using that SIM for the rest of the day and hands deposits to a helper. Copy them from Exchange → attempts.</p>
        </div>
        <div class="field">
            <label for="failure_words">Failure screen words (optional)</label>
            <textarea id="failure_words" name="failure_words" rows="2" placeholder="lama helin"><?php echo e(old('failure_words', $flow->failure_words)); ?></textarea>
            <p class="hint">Telesom’s reply when the payment is refused (e.g. wrong merchant). Nothing was sent; the app retries later.</p>
        </div>

        <div class="form-grid form-grid--2">
            <div class="field">
                <label for="sort_order">Order in the app’s list</label>
                <input id="sort_order" type="number" name="sort_order" value="<?php echo e(old('sort_order', $flow->sort_order ?? 0)); ?>" min="0" max="999">
            </div>
            <div class="field" style="align-self:end;">
                <input type="hidden" name="is_active" value="0">
                <label class="check"><input type="checkbox" name="is_active" value="1" <?php if(old('is_active', $flow->is_active)): echo 'checked'; endif; ?>> On (phones can use it)</label>
            </div>
        </div>

        <div class="btn-row">
            <button type="submit" class="btn btn--primary"><?php echo e($flow->exists ? 'Save changes' : 'Create flow'); ?></button>
            <a href="<?php echo e(route('portal.ussd-flows.index')); ?>" class="btn btn--secondary">Cancel</a>
        </div>
    </div>
</form>

<script>
(function () {
    var types = <?php echo json_encode($types, 15, 512) ?>;
    var initial = <?php echo json_encode(array_values($steps), 15, 512) ?>;
    var errors = <?php echo json_encode(collect($errors->getMessages())->filter(fn ($v, $k) => str_starts_with($k, 'steps.'))->map(fn ($v) => $v[0])) ?>;
    var box = document.getElementById('steps');
    var preview = document.getElementById('preview');
    if (!box || box.dataset.ready) return;
    box.dataset.ready = '1';

    function needsValue(t) { return t === 'dial' || t === 'input'; }
    function line(t, v) {
        if (t === 'pin1') return '{PIN}';
        if (t === 'pin2') return '{PIN2}';
        if (t === 'confirm') return '1';
        return v || '…';
    }

    function render(steps) {
        box.innerHTML = '';
        steps.forEach(function (s, i) {
            var row = document.createElement('div');
            row.className = 'form-grid';
            row.style.cssText = 'grid-template-columns:2.2rem 15rem 1fr auto;align-items:start;gap:0.5rem;margin-bottom:0.5rem;';
            var opts = Object.keys(types).map(function (k) {
                return '<option value="' + k + '"' + (k === s.type ? ' selected' : '') + '>' + types[k] + '</option>';
            }).join('');
            var err = errors['steps.' + i + '.value'] || errors['steps.' + i + '.type'] || '';
            row.innerHTML =
                '<div class="cell-mono" style="padding-top:0.7rem;">' + (i + 1) + '.</div>' +
                '<div class="field" style="margin:0;"><select name="steps[' + i + '][type]">' + opts + '</select></div>' +
                '<div class="field" style="margin:0;"><input type="text" name="steps[' + i + '][value]" maxlength="120" ' +
                    'placeholder="' + (s.type === 'dial' ? '*805*{RECIPIENT}*{AMOUNT}*{PIN2}#' : '1') + '" ' +
                    (needsValue(s.type) ? '' : 'disabled style="opacity:.45" ') + '>' +
                    (err ? '<p class="error">' + err + '</p>' : '') + '</div>' +
                '<div class="btn-row" style="margin:0;padding-top:0.25rem;">' +
                    '<button type="button" class="btn btn--secondary btn--tiny" data-move="-1" title="Move up">↑</button>' +
                    '<button type="button" class="btn btn--secondary btn--tiny" data-move="1" title="Move down">↓</button>' +
                    '<button type="button" class="btn btn--danger btn--tiny" data-remove title="Remove">✕</button>' +
                '</div>';
            row.querySelector('input').value = s.value || '';
            row.querySelector('select').addEventListener('change', function (e) {
                steps[i].type = e.target.value;
                render(steps);
            });
            row.querySelector('input').addEventListener('input', function (e) {
                steps[i].value = e.target.value;
                updatePreview(steps);
            });
            row.querySelectorAll('[data-move]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var j = i + parseInt(b.dataset.move, 10);
                    if (j < 0 || j >= steps.length) return;
                    var t = steps[i]; steps[i] = steps[j]; steps[j] = t;
                    errors = {};
                    render(steps);
                });
            });
            row.querySelector('[data-remove]').addEventListener('click', function () {
                if (steps.length <= 1) return;
                steps.splice(i, 1);
                errors = {};
                render(steps);
            });
            box.appendChild(row);
        });
        updatePreview(steps);
    }

    function updatePreview(steps) {
        preview.textContent = steps.map(function (s, i) { return (i + 1) + '. ' + line(s.type, s.value); }).join('\n');
    }

    var steps = initial.length ? initial : [{ type: 'dial', value: '' }, { type: 'pin1', value: '' }];
    render(steps);

    document.getElementById('add-step').addEventListener('click', function () {
        steps.push({ type: 'input', value: '' });
        render(steps);
    });
    var merchant = document.getElementById('load-merchant');
    if (merchant) {
        merchant.addEventListener('click', function () {
            steps = [
                { type: 'dial', value: '*805*{RECIPIENT}*{AMOUNT}*{PIN2}#' },
                { type: 'pin1', value: '' }
            ];
            document.getElementById('name').value = 'Merchant payment';
            document.getElementById('key').value = 'merchant';
            document.getElementById('recipient_label').value = 'Merchant number';
            document.getElementById('pin2_label').value = 'PIN2';
            errors = {};
            render(steps);
        });
    }
    // The app's built-in bank transfer, as a starting point for a bank whose menu differs a little.
    var bank = document.getElementById('load-bank');
    if (bank) {
        bank.addEventListener('click', function () {
            steps = [
                { type: 'dial', value: '*800#' },
                { type: 'pin1', value: '' },
                { type: 'input', value: '5' },
                { type: 'input', value: '2' },
                { type: 'input', value: '{AMOUNT}' },
                { type: 'confirm', value: '' },
                { type: 'input', value: '{BANK_PIN}' },
                { type: 'confirm', value: '' }
            ];
            document.getElementById('name').value = 'Bank transfer';
            document.getElementById('key').value = 'bank-transfer';
            document.getElementById('recipient_label').value = '';
            document.getElementById('pin2_label').value = 'Bank PIN';
            errors = {};
            render(steps);
        });
    }
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/ussd-flows/form.blade.php ENDPATH**/ ?>