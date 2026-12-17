<?php $__env->startSection('title', 'Dashboard'); ?>

<?php $__env->startSection('content'); ?>
<div class="page-header" style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:1rem;">
    <div>
        <h1>Dashboard</h1>
        <p>License health, sales mix, and synced transfer activity — use this to renew, follow up, and plan.</p>
    </div>
    <div class="btn-row" style="margin:0;">
        <a href="<?php echo e(route('portal.customers.index', ['new' => 1])); ?>" class="btn btn--primary">+ New customer</a>
        <a href="<?php echo e(route('portal.agents.index', ['new' => 1])); ?>" class="btn btn--secondary">+ New agent</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-value"><?php echo e($customerCount); ?></div>
        <div class="stat-label">Customers</div>
        <div class="stat-delta <?php echo e($customerGrowth >= 0 ? 'up' : 'down'); ?>">
            <?php echo e($customerGrowth >= 0 ? '+' : ''); ?><?php echo e($customerGrowth); ?> this month
            <span style="font-weight:500;color:var(--text-secondary);">(<?php echo e($newLastMonth); ?> last month)</span>
        </div>
    </div>
    <div class="stat-card stat-card--ok">
        <div class="stat-value"><?php echo e($activeLicenses); ?></div>
        <div class="stat-label">Active licenses</div>
        <div class="stat-delta"><?php echo e($licenseCount); ?> total · <?php echo e($revokedLicenses); ?> revoked</div>
    </div>
    <div class="stat-card stat-card--warn">
        <div class="stat-value"><?php echo e($expiringSoon); ?></div>
        <div class="stat-label">Expiring in 7 days</div>
        <div class="stat-delta">Renew now so they are not locked out</div>
    </div>
    <div class="stat-card <?php echo e($expiredLicenses > 0 ? 'stat-card--danger' : ''); ?>">
        <div class="stat-value"><?php echo e($expiredLicenses); ?></div>
        <div class="stat-label">Expired (need action)</div>
        <div class="stat-delta"><?php echo e($neverActivated); ?> never signed in</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo e(number_format($transfersThisMonth)); ?></div>
        <div class="stat-label">Transfers · <?php echo e($thisPeriod); ?></div>
        <div class="stat-delta">From app usage sync</div>
    </div>
    <div class="stat-card">
        <div class="stat-value">$<?php echo e(number_format($volumeThisMonth, 2)); ?></div>
        <div class="stat-label">Transfer volume · <?php echo e($thisPeriod); ?></div>
        <div class="stat-delta"><?php echo e($agentCount); ?> active agents</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo e($agentCustomers); ?></div>
        <div class="stat-label">Agent-marked customers</div>
        <div class="stat-delta"><?php echo e($directCustomers); ?> direct / admin sales</div>
    </div>
    <div class="stat-card">
        <?php
            $viaAgents = $customerCount > 0 ? round(100 * $agentCustomers / $customerCount) : 0;
        ?>
        <div class="stat-value"><?php echo e($viaAgents); ?>%</div>
        <div class="stat-label">Sales via agents</div>
        <div class="stat-delta">Rest are admin / direct</div>
    </div>
</div>

<div class="chart-grid">
    <div class="card card--flush">
        <div style="padding:1.15rem 1.25rem 0.5rem;">
            <h2 style="margin:0;font-size:1.05rem;font-weight:700;">Renew in the next 14 days</h2>
            <p class="hint" style="margin:0.35rem 0 0;">Open the customer and extend expiry before they are locked out.</p>
        </div>
        <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-expiring", "compact" => true, "dates" => true, "placeholder" => "Search customer, exchange # or date…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="table-wrap">
            <table id="tbl-expiring" class="data-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Remaining</th>
                        <th>Expires</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $expiringList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $license): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td>
                                <?php echo e($license->appAccount?->username ?: $license->appAccount?->phone ?: '—'); ?>

                                <?php if($license->appAccount?->exchange_number): ?>
                                    <div class="hint" style="margin:0;"><?php echo e($license->appAccount->exchange_number); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($license->remainingDaysLabel()); ?></td>
                            <td class="cell-mono"><?php if (isset($component)) { $__componentOriginal0da8235d2d96274f8680ccda5445231c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal0da8235d2d96274f8680ccda5445231c = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'components.date','data' => ['at' => $license->expires_at,'format' => 'Y-m-d']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? $attributes->all() : [])); ?>
<?php $component->withName('date'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag): ?>
<?php $attributes = $attributes->except(\Illuminate\View\AnonymousComponent::ignoredParameterNames()); ?>
<?php endif; ?>
<?php $component->withAttributes(['at' => \Illuminate\View\Compilers\BladeCompiler::sanitizeComponentAttribute($license->expires_at),'format' => 'Y-m-d']); ?>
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
                            <td>
                                <?php if($license->appAccount): ?>
                                    <a href="<?php echo e(route('portal.customers.show', $license->appAccount)); ?>" class="link-arrow">Open →</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;padding:1.75rem;color:var(--text-secondary);">No licenses expire in the next 14 days.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card card--flush">
        <div style="padding:1.15rem 1.25rem 0.5rem;">
            <h2 style="margin:0;font-size:1.05rem;font-weight:700;">Top agents</h2>
            <p class="hint" style="margin:0.35rem 0 0;">Who is marking the most app sales.</p>
        </div>
        <?php echo $__env->make('portal.partials.table-search', ['search' => ["target" => "tbl-top-agents", "compact" => true, "placeholder" => "Search agent or code…"]], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="table-wrap">
            <table id="tbl-top-agents" class="data-table">
                <thead>
                    <tr>
                        <th>Agent</th>
                        <th>Code</th>
                        <th>Customers</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php $__empty_1 = true; $__currentLoopData = $topAgents; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $agent): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                        <tr>
                            <td><?php echo e($agent->name); ?></td>
                            <td><span class="cell-mono"><?php echo e($agent->code); ?></span></td>
                            <td><span class="badge badge--muted"><?php echo e($agent->customers_count); ?></span></td>
                            <td><a href="<?php echo e(route('portal.agents.show', $agent)); ?>" class="link-arrow">Open →</a></td>
                        </tr>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                        <tr>
                            <td colspan="4" style="text-align:center;padding:1.75rem;color:var(--text-secondary);">No agents yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="chart-grid">
    <div class="card chart-card">
        <h2>New customers (6 months)</h2>
        <p class="hint">Are we adding accounts, or is growth flat?</p>
        <canvas id="chartCustomers" height="220"></canvas>
    </div>
    <div class="card chart-card">
        <h2>Synced transfers (6 months)</h2>
        <p class="hint">Count and dollar volume from phones that synced online.</p>
        <canvas id="chartTransfers" height="220"></canvas>
    </div>
    <div class="card chart-card">
        <h2>License health</h2>
        <p class="hint">Expired and “expiring” are the renew queue.</p>
        <canvas id="chartHealth" height="220"></canvas>
    </div>
    <div class="card chart-card">
        <h2>Channel mix</h2>
        <p class="hint">Direct vs agent-marked customers.</p>
        <canvas id="chartChannel" height="220"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;
    if (window.__sugeDashCharts) {
        window.__sugeDashCharts.forEach(function (c) { try { c.destroy(); } catch (e) {} });
    }
    window.__sugeDashCharts = [];

    var labels = <?php echo json_encode($chartLabels, 15, 512) ?>;
    var customers = <?php echo json_encode($chartCustomers, 15, 512) ?>;
    var xferCount = <?php echo json_encode($chartTransferCounts, 15, 512) ?>;
    var xferSum = <?php echo json_encode($chartTransferSums, 15, 512) ?>;
    var health = <?php echo json_encode($chartLicenseHealth, 15, 512) ?>;
    var direct = <?php echo e((int) $directCustomers); ?>;
    var viaAgent = <?php echo e((int) $agentCustomers); ?>;

    var tick = { color: '#5C6770', font: { size: 11 } };
    var grid = { color: 'rgba(213,222,230,.7)' };

    function el(id) { return document.getElementById(id); }

    if (el('chartCustomers')) {
        window.__sugeDashCharts.push(new Chart(el('chartCustomers'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'New customers',
                    data: customers,
                    borderColor: '#00B7D4',
                    backgroundColor: 'rgba(26,201,230,.18)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 4,
                    pointBackgroundColor: '#00B7D4'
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

    if (el('chartTransfers')) {
        window.__sugeDashCharts.push(new Chart(el('chartTransfers'), {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Transfers',
                        data: xferCount,
                        backgroundColor: '#7C6CFF',
                        borderRadius: 6,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Volume $',
                        data: xferSum,
                        type: 'line',
                        borderColor: '#FF8E53',
                        backgroundColor: 'rgba(255,142,83,.15)',
                        tension: 0.35,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                scales: {
                    x: { ticks: tick, grid: { display: false } },
                    y: { beginAtZero: true, ticks: tick, grid: grid, position: 'left' },
                    y1: { beginAtZero: true, ticks: tick, grid: { display: false }, position: 'right' }
                }
            }
        }));
    }

    if (el('chartHealth')) {
        window.__sugeDashCharts.push(new Chart(el('chartHealth'), {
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

    if (el('chartChannel')) {
        window.__sugeDashCharts.push(new Chart(el('chartChannel'), {
            type: 'doughnut',
            data: {
                labels: ['Direct / admin', 'Agent-marked'],
                datasets: [{
                    data: [direct, viaAgent],
                    backgroundColor: ['#00B7D4', '#7C6CFF'],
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

<?php echo $__env->make('portal.layout', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH /Applications/MAMP/htdocs/nasiye-sarif-server/resources/views/portal/dashboard.blade.php ENDPATH**/ ?>