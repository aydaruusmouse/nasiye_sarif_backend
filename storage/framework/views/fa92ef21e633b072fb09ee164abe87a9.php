<?php $attributes ??= new \Illuminate\View\ComponentAttributeBag;

$__newAttributes = [];
$__propNames = \Illuminate\View\ComponentAttributeBag::extractPropNames((['at' => null, 'format' => 'j M Y', 'relative' => false, 'empty' => '']));

foreach ($attributes->all() as $__key => $__value) {
    if (in_array($__key, $__propNames)) {
        $$__key = $$__key ?? $__value;
    } else {
        $__newAttributes[$__key] = $__value;
    }
}

$attributes = new \Illuminate\View\ComponentAttributeBag($__newAttributes);

unset($__propNames);
unset($__newAttributes);

foreach (array_filter((['at' => null, 'format' => 'j M Y', 'relative' => false, 'empty' => '']), 'is_string', ARRAY_FILTER_USE_KEY) as $__key => $__value) {
    $$__key = $$__key ?? $__value;
}

$__defined_vars = get_defined_vars();

foreach ($attributes->all() as $__key => $__value) {
    if (array_key_exists($__key, $__defined_vars)) unset($$__key);
}

unset($__defined_vars, $__key, $__value); ?>

<?php if($at): ?><time datetime="<?php echo e($at->format('Y-m-d\TH:i')); ?>" title="<?php echo e($at->format('j M Y H:i')); ?>" <?php echo e($attributes); ?>><?php echo e($relative ? $at->diffForHumans() : $at->format($format)); ?></time><?php else: ?><?php echo e($empty); ?><?php endif; ?>
<?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/components/date.blade.php ENDPATH**/ ?>