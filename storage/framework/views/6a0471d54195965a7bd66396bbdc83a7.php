<?php
    // Search bar for a table.
    //  client mode (default): filters the rows of table#$target as you type — every column, dates
    //    (<x-date>) by day/month and a From/To range. For tables that show all their rows.
    //  server mode: a GET form (q, from, to) for paged tables; keep = other query params to carry.
    // Use: @include('portal.partials.table-search', ['search' => ['search' => ['target' => 'tbl-x', ...]]])
    // Settings are passed as $search (an array) so they never clash with the page's own variables.
    $o = $search ?? [];
    $mode = $o['mode'] ?? 'client';
    $dates = $o['dates'] ?? false;
    $compact = $o['compact'] ?? false;
    $keep = $o['keep'] ?? [];
    $q = $o['q'] ?? '';
    $from = $o['from'] ?? '';
    $to = $o['to'] ?? '';
    $placeholder = $o['placeholder'] ?? 'Search this table…';
    $target = $o['target'] ?? '';
    $count = $o['count'] ?? '';
    $action = $o['action'] ?? url()->current();
?>
<form class="tsearch <?php echo e($compact ? 'tsearch--compact' : ''); ?>" role="search" method="GET"
    action="<?php echo e($action); ?>"
    data-table-search="<?php echo e($mode); ?>" <?php if($mode === 'client'): ?> data-target="<?php echo e($target); ?>" <?php endif; ?>>
    <div class="cust-search tsearch-input">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" name="q" value="<?php echo e($q); ?>" autocomplete="off" placeholder="<?php echo e($placeholder); ?>" aria-label="<?php echo e($placeholder); ?>">
        <button type="button" class="cust-search-clear" data-tsearch-clear title="Clear" aria-label="Clear search" <?php if($q === ''): ?> hidden <?php endif; ?>>×</button>
    </div>
    <?php if($dates): ?>
        <label class="tsearch-date"><span>From</span><input type="date" name="from" value="<?php echo e($from); ?>"></label>
        <label class="tsearch-date"><span>To</span><input type="date" name="to" value="<?php echo e($to); ?>"></label>
    <?php endif; ?>
    <?php $__currentLoopData = $keep; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $name => $value): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if($value !== null && $value !== ''): ?><input type="hidden" name="<?php echo e($name); ?>" value="<?php echo e($value); ?>"><?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <span class="tsearch-count" data-tsearch-count><?php echo e($count); ?></span>
</form>
<?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/partials/table-search.blade.php ENDPATH**/ ?>