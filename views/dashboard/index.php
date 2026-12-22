<?php

$vehicleManager = new VehicleManager($db);
$customerModel = new Customer($db);
$rentalModel = new Rental($db);

$fleetStats = $vehicleManager->getStats();
$typeBreakdown = $vehicleManager->getTypeBreakdown();
$customerStats = $customerModel->getStats();
$metrics = $rentalModel->getDashboardMetrics();

$today = date('Y-m-d');
$maxMonthlyRev = 0;
foreach ($metrics['monthly_revenue'] as $mr) {
    if ((int) $mr['total_revenue'] > $maxMonthlyRev) {
        $maxMonthlyRev = (int) $mr['total_revenue'];
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= e(__('nav.dashboard')) ?></h1>
        <p class="page-description"><?= e(__('dashboard.desc')) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php?page=vehicles" class="btn-ui btn-ui-outline">
            <i data-lucide="car-front"></i>
            <span><?= e(__('dashboard.btn_vehicles')) ?></span>
        </a>
        <a href="index.php?page=rental-create" class="btn-ui btn-ui-primary">
            <i data-lucide="key-round"></i>
            <span><?= e(__('dashboard.btn_new_rental')) ?></span>
        </a>
    </div>
</div>

<?php if ($metrics['overdue_count'] > 0): ?>
    <div class="ui-alert ui-alert-warning">
        <div class="ui-alert-content">
            <i data-lucide="alert-triangle" style="width:16px;height:16px;flex-shrink:0;"></i>
            <span><?= e(__('dashboard.overdue_alert', ['count' => $metrics['overdue_count']])) ?></span>
        </div>
        <a href="index.php?page=rentals&status=overdue" class="btn-ui btn-ui-warning-outline btn-ui-sm">
            <?= e(__('dashboard.overdue_action')) ?> &rarr;
        </a>
    </div>
<?php endif; ?>

<!-- KPI Metric Grid -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('dashboard.kpi.fleet')) ?></span>
                <i data-lucide="car-front" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums"><?= $fleetStats['total'] ?></div>
            <div class="kpi-sub">
                <?= e(__('dashboard.kpi.fleet_sub', [
                    'available' => $fleetStats['available'],
                    'maintenance' => $fleetStats['maintenance'],
                ])) ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('dashboard.kpi.rented')) ?></span>
                <i data-lucide="key-round" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums"><?= $fleetStats['rented'] ?></div>
            <div class="kpi-sub">
                <?php if ($metrics['overdue_count'] > 0): ?>
                    <a href="index.php?page=rentals&status=overdue" class="text-decoration-none text-danger fw-medium">
                        <?= e(__('dashboard.kpi.rented_sub', ['overdue' => $metrics['overdue_count']])) ?> &rarr;
                    </a>
                <?php else: ?>
                    <?= e(__('dashboard.kpi.rented_ok')) ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('dashboard.kpi.revenue')) ?></span>
                <i data-lucide="wallet" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums" style="font-size:21px;"><?= formatRupiah($metrics['total_revenue']) ?></div>
            <div class="kpi-sub">
                <?= e(__('dashboard.kpi.revenue_sub', ['count' => $metrics['active_tx_count']])) ?>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('dashboard.kpi.customers')) ?></span>
                <i data-lucide="users" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums"><?= $customerStats['active'] ?></div>
            <div class="kpi-sub">
                <?= e(__('dashboard.kpi.customers_sub', ['total' => $customerStats['total']])) ?>
            </div>
        </div>
    </div>
</div>

<!-- Main Dashboard Panels -->
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="ui-card h-100">
            <div class="ui-card-header">
                <div>
                    <h2 class="ui-card-title"><?= e(__('dashboard.recent_rentals')) ?></h2>
                    <p class="ui-card-desc"><?= e(__('dashboard.recent_rentals_desc')) ?></p>
                </div>
                <a href="index.php?page=rentals" class="btn-ui btn-ui-outline btn-ui-sm"><?= e(__('common.view_all')) ?></a>
            </div>
            <div class="ui-card-body">
                <div class="ui-table-wrap">
                    <table class="ui-table">
                        <thead>
                            <tr>
                                <th><?= e(__('rentals.col.customer')) ?></th>
                                <th><?= e(__('rentals.col.vehicle')) ?></th>
                                <th class="text-end"><?= e(__('rentals.col.total')) ?></th>
                                <th><?= e(__('common.status')) ?></th>
                                <th class="text-end"><?= e(__('rentals.btn_receipt')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($metrics['recent_rentals'])): ?>
                                <tr>
                                    <td colspan="5" class="ui-empty"><?= e(__('dashboard.no_rentals')) ?></td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($metrics['recent_rentals'] as $row): ?>
                                    <?php
                                    $isOverdue = $row['status'] === 'ongoing' && $row['due_date'] < $today;
                                    $displayStatus = $isOverdue ? 'overdue' : $row['status'];
                                    ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight:500;"><?= e($row['customer_name']) ?></div>
                                            <div style="font-size:12px;color:var(--muted-foreground);" class="tabular-nums">
                                                <?= e($row['rental_code']) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div style="font-weight:500;"><?= e($row['vehicle_name']) ?></div>
                                            <div style="font-size:12px;color:var(--muted-foreground);">
                                                <?= e(tVehicleType($row['vehicle_type'])) ?> &middot; <?= e($row['license_plate']) ?>
                                            </div>
                                        </td>
                                        <td class="text-end tabular-nums" style="font-weight:600;">
                                            <?= formatRupiah($row['total_cost']) ?>
                                        </td>
                                        <td>
                                            <span class="<?= statusBadgeClass($displayStatus) ?>">
                                                <?= e(tStatus($displayStatus)) ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <a href="index.php?page=receipt&id=<?= (int) $row['id'] ?>" class="btn-ui btn-ui-outline btn-ui-sm">
                                                <?= e(__('common.view')) ?>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5 d-flex flex-column gap-3">
        <!-- Monthly Revenue Bars -->
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="ui-card-title"><?= e(__('dashboard.monthly_revenue')) ?></h2>
                    <p class="ui-card-desc"><?= e(__('dashboard.monthly_revenue_desc')) ?></p>
                </div>
                <a href="index.php?page=reports" class="btn-ui btn-ui-ghost btn-ui-sm"><?= e(__('nav.reports')) ?></a>
            </div>
            <div class="ui-card-body">
                <?php if (empty($metrics['monthly_revenue'])): ?>
                    <div class="ui-empty py-3"><?= e(__('dashboard.no_revenue')) ?></div>
                <?php else: ?>
                    <?php foreach ($metrics['monthly_revenue'] as $mr): ?>
                        <?php $pct = $maxMonthlyRev > 0 ? round(((int) $mr['total_revenue'] / $maxMonthlyRev) * 100) : 0; ?>
                        <div class="bar-row">
                            <div class="bar-meta">
                                <span style="font-weight:500;"><?= e($mr['month_label']) ?></span>
                                <span class="tabular-nums" style="font-weight:600;"><?= formatRupiah($mr['total_revenue']) ?></span>
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill" style="width: <?= max(4, $pct) ?>%;"></div>
                            </div>
                            <div style="font-size:11.5px;color:var(--muted-foreground);">
                                <?= e(__('dashboard.tx_count', ['count' => (int) $mr['tx_count']])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Fleet Breakdown by Type -->
        <div class="ui-card">
            <div class="ui-card-header">
                <div>
                    <h2 class="ui-card-title"><?= e(__('dashboard.fleet_breakdown')) ?></h2>
                    <p class="ui-card-desc"><?= e(__('dashboard.fleet_breakdown_desc')) ?></p>
                </div>
                <a href="index.php?page=simulator" class="btn-ui btn-ui-ghost btn-ui-sm"><?= e(__('nav.simulator')) ?></a>
            </div>
            <div class="ui-card-body">
                <?php if (empty($typeBreakdown)): ?>
                    <div class="ui-empty py-3"><?= e(__('vehicles.empty')) ?></div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($typeBreakdown as $tb): ?>
                            <?php
                            $icon = match ($tb['type']) {
                                'car' => 'car',
                                'motorcycle' => 'bike',
                                'bus' => 'bus',
                                default => 'truck',
                            };
                            ?>
                            <div class="d-flex align-items-center justify-content-between py-2" style="border-bottom:1px solid var(--border);">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="vehicle-icon-box">
                                        <i data-lucide="<?= e($icon) ?>"></i>
                                    </span>
                                    <div>
                                        <div style="font-weight:500;font-size:13.5px;"><?= e(tVehicleType($tb['type'])) ?></div>
                                        <div style="font-size:12px;color:var(--muted-foreground);" class="tabular-nums">
                                            <?= formatRupiah($tb['min_rate']) ?>+ / <?= e(__('common.day')) ?>
                                        </div>
                                    </div>
                                </div>
                                <span class="ui-badge ui-badge-neutral tabular-nums">
                                    <?= e(__('dashboard.available_of', [
                                        'available' => (int) $tb['available'],
                                        'total' => (int) $tb['total'],
                                    ])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
