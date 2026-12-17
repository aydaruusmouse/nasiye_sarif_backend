<?php
    $license = $account->primaryLicense();
?>
<?php if($license === null): ?>
    <span class="badge badge--muted">No license</span>
<?php elseif($license->isRevoked()): ?>
    <span class="badge" style="background:var(--danger-bg);color:#b91c1c;">Revoked</span>
<?php elseif($license->isExpired()): ?>
    <span class="badge" style="background:#fff7ed;color:#c2410c;">Expired</span>
<?php else: ?>
    <span class="badge badge--ok">Active</span>
<?php endif; ?>
<?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/partials/license-status.blade.php ENDPATH**/ ?>