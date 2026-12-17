<?php $__env->startSection('title', 'Agent dashboard'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>Agent dashboard</h1>
        <p>Your marked customers and license health only — register sales, track status, and follow up with admin for renewals.</p>
    </div>
    <div class="btn-row" style="margin:0;">
        <a href="<?php echo e(route('agent.customers.index', ['new' => 1])); ?>" class="btn btn--primary">+ Create new Customer</a>
        <a href="<?php echo e(route('agent.customers.index')); ?>" class="btn btn--secondary">My customers</a>
    </div>
</div>

<div class="card agent-identity-card" style="margin-bottom:1.25rem;padding:1.25rem 1.35rem;">
    <div style="display:flex;flex-wrap:wrap;gap:1.5rem 2rem;align-items:flex-start;">
        <div style="flex:1;min-width:12rem;">
            <div class="hint" style="margin:0 0 0.35rem;font-size:0.72rem;text-transform:uppercase;letter-spacing:0.07em;font-weight:700;">Field agent</div>
            <div style="font-size:1.35rem;font-weight:700;color:var(--text);"><?php echo e($agent->name); ?></div>
            <div class="hint" style="margin-top:0.35rem;"><?php echo e($agent->email); ?> · <span class="cell-mono"><?php echo e($agent->phone); ?></span></div>
        </div>
        <div style="min-width:10rem;">
            <div class="hint" style="margin:0 0 0.35rem;font-size:0.72rem;text-transform:uppercase;letter-spacing:0.07em;font-weight:700;">Your mark code</div>
            <div class="cell-mono" style="font-size:1.25rem;font-weight:700;color:#0891b2;"><?php echo e($agent->code); ?></div>
            <div class="hint" style="margin-top:0.35rem;">Customers you register are tagged to this code.</div>
        </div>
        <div style="min-width:10rem;">
            <div class="hint" style="margin:0 0 0.35rem;font-size:0.72rem;text-transform:uppercase;letter-spacing:0.07em;font-weight:700;">Agent since</div>
            <div style="font-weight:600;color:var(--text);"><?php echo e($agent->created_at?->format('M j, Y') ?? '—'); ?></div>
            <?php if($agent->is_active): ?>
                <span class="badge badge--ok" style="margin-top:0.45rem;">Account active</span>
            <?php else: ?>
                <span class="badge" style="margin-top:0.45rem;background:var(--danger-bg);color:#b91c1c;">Disabled</span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-value"><?php echo e($customerCount); ?></div>
        <div class="stat-label">Customers you marked</div>
        <div class="stat-delta <?php echo e($salesGrowth >= 0 ? 'up' : 'down'); ?>">
            <?php echo e($salesGrowth >= 0 ? '+' : ''); ?><?php echo e($salesGrowth); ?> vs last month
            <span style="font-weight:500;color:var(--text-secondary);">(<?php echo e($newThisMonth); ?> this month)</span>
        </div>
    </div>
    <div class="stat-card stat-card--ok">
        <div class="stat-value"><?php echo e($activeLicenses); ?></div>
        <div class="stat-label">Active licenses</div>
        <div class="stat-delta">In your portfolio right now</div>
    </div>
    <div class="stat-card stat-card--warn">
        <div class="stat-value"><?php echo e($expiringSoon); ?></div>
        <div class="stat-label">Expiring in 7 days</div>
        <div class="stat-delta">Contact admin to renew</div>
    </div>
    <div class="stat-card <?php echo e($expiredLicenses > 0 ? 'stat-card--danger' : ''); ?>">
        <div class="stat-value"><?php echo e($expiredLicenses); ?></div>
        <div class="stat-label">Expired licenses</div>
        <div class="stat-delta"><?php echo e($neverSignedIn); ?> never signed in to app</div>
    </div>
</div>

<div class="chart-grid">
    <div class="card chart-card">
        <h2>Your registrations (6 months)</h2>
        <p class="hint">New customers marked with <?php echo e($agent->code); ?>.</p>
        <div style="height:220px;position:relative;">
            <canvas id="chartAgentRegistrations"></canvas>
        </div>
    </div>
    <div class="card chart-card">
        <h2>License health (your customers)</h2>
        <p class="hint">Read-only view — renewals are handled by admin.</p>
        <div style="height:220px;position:relative;">
            <canvas id="chartAgentHealth"></canvas>
        </div>
    </div>
</div>

<div class="dashboard-tables-stack">
    <div class="card card--flush">
        <div style="padding:1rem 1.25rem 0.5rem;">
            <h2 style="margin:0;font-size:1.05rem;font-weight:700;">Recent marked customers</h2>
            <p class="hint" style="margin:0.35rem 0 0;">All customers registered on your mark code.</p>
        </div>
        <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-recent-customers", "compact" => true, "placeholder" => "Search username, phone, exchange # or status…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="table-wrap table-wrap--fit">
            <table id="tbl-recent-customers" class="data-table data-table--fit">
                <thead>
                    <tr>
                        <th style="width:18%;">Username</th>
                        <th style="width:18%;">Phone</th>
                        <th style="width:16%;">Exchange #</th>
                        <th style="width:14%;">Status</th>
                        <th style="width:14%;">Remaining</th>
                        <th class="col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $recentCustomers; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $account): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <?php $license = $account->primaryLicense(); ?>
                        <tr>
                            <td><?php echo e($account->username ?: '—'); ?></td>
                            <td><span class="cell-mono"><?php echo e($account->phone); ?></span></td>
                            <td><span class="cell-mono"><?php echo e($account->exchange_number ?: '—'); ?></span></td>
                            <td><?php echo $__env->make('portal.partials.license-status', ['account' => $account], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></td>
                            <td><?php echo e($license?->remainingDaysLabel() ?? '—'); ?></td>
                            <td class="col-actions cell-actions">
                                <a href="<?php echo e(route('agent.customers.show', $account)); ?>" class="link-arrow">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="6" style="text-align:center;padding:2rem;color:var(--text-secondary);">
                                No customers yet. Create your first customer with the button above.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card--flush">
        <div style="padding:1rem 1.25rem 0.5rem;">
            <h2 style="margin:0;font-size:1.05rem;font-weight:700;">Follow up with admin</h2>
            <p class="hint" style="margin:0.35rem 0 0;">Expired or expiring licenses — contact admin to renew.</p>
        </div>
        <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-follow-up", "compact" => true, "dates" => true, "placeholder" => "Search customer, reason or date…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="table-wrap table-wrap--fit">
            <table id="tbl-follow-up" class="data-table data-table--fit">
                <thead>
                    <tr>
                        <th style="width:20%;">Customer</th>
                        <th style="width:18%;">Phone</th>
                        <th style="width:14%;">Expires</th>
                        <th>Note</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $followUpRows; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($row['account']->username ?: '—'); ?></td>
                            <td><span class="cell-mono"><?php echo e($row['account']->phone); ?></span></td>
                            <td><?php if (isset($component)) { $__componentOriginal0da8235d2d96274f8680ccda5445231c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0da8235d2d96274f8680ccda5445231c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.date','data' => ['at' => $row['license']->expires_at,'format' => 'Y-m-d','empty' => 'Never']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($row['license']->expires_at),'format' => 'Y-m-d','empty' => 'Never']); ?>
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
                            <td><span class="hint" style="margin:0;"><?php echo e($row['reason']); ?></span></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;padding:2rem;color:var(--text-secondary);">
                                No renewals needed in the next 14 days.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;
    if (window.__sugeAgentCharts) {
        window.__sugeAgentCharts.forEach(function (c) { try { c.destroy(); } catch (e) {} });
    }
    window.__sugeAgentCharts = [];

    var labels = <?php echo json_encode($chartLabels, 15, 512) ?>;
    var registrations = <?php echo json_encode($chartRegistrations, 15, 512) ?>;
    var health = <?php echo json_encode($licenseHealth, 15, 512) ?>;
    var tick = { color: '#5C6770', font: { size: 11 } };
    var grid = { color: 'rgba(213,222,230,.7)' };

    function el(id) { return document.getElementById(id); }

    if (el('chartAgentRegistrations')) {
        window.__sugeAgentCharts.push(new Chart(el('chartAgentRegistrations'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Registrations',
                    data: registrations,
                    backgroundColor: '#7C6CFF',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: tick, grid: { display: false } },
                    y: { beginAtZero: true, ticks: tick, grid: grid, precision: 0 }
                }
            }
        }));
    }

    if (el('chartAgentHealth')) {
        window.__sugeAgentCharts.push(new Chart(el('chartAgentHealth'), {
            type: 'doughnut',
            data: {
                labels: ['Active', 'Expiring 7d', 'Expired', 'Revoked'],
                datasets: [{
                    data: [health.active, health.expiring, health.expired, health.revoked],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#94a3b8'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                cutout: '62%'
            }
        }));
    }
})();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/agent/dashboard.blade.php ENDPATH**/ ?>