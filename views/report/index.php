<?php

$rentalModel = new Rental($db);

$startDate = trim($_GET['start_date'] ?? '');
$endDate = trim($_GET['end_date'] ?? '');
$typeFilter = $_GET['type'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$report = $rentalModel->getReport($startDate, $endDate, $typeFilter, $statusFilter);
$rows = $report['rows'];
$recap = $report['recap'];

// Handle CSV Export
if (($_GET['export'] ?? '') === 'csv') {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    $filename = 'vehicle-rental-report-' . date('Ymd-His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    fputcsv($out, [
        __('rentals.col.code'),
        __('rentals.col.customer'),
        __('customers.field.phone'),
        __('rentals.col.vehicle'),
        __('vehicles.col.type'),
        __('vehicles.field.plate'),
        __('rental_create.rental_date'),
        __('rental_create.due_date'),
        __('rentals.return_date'),
        __('rental_create.duration'),
        __('rental_create.base_cost'),
        __('rental_create.adjustment'),
        __('rentals.col.rental_cost'),
        __('rentals.col.late_fee'),
        __('rentals.col.total'),
        __('common.status'),
    ]);

    foreach ($rows as $r) {
        fputcsv($out, [
            $r['rental_code'],
            $r['customer_name'],
            $r['customer_phone'],
            $r['vehicle_name'],
            tVehicleType($r['vehicle_type']),
            $r['license_plate'],
            $r['rental_date'],
            $r['due_date'],
            $r['return_date'] ?? '-',
            $r['duration_days'],
            $r['base_cost'],
            $r['adjustment_amount'],
            $r['rental_cost'],
            $r['late_fee'],
            $r['total_cost'],
            tStatus($r['status']),
        ]);
    }

    fclose($out);
    exit;
}

$queryArgs = array_filter([
    'page' => 'reports',
    'start_date' => $startDate,
    'end_date' => $endDate,
    'type' => $typeFilter,
    'status' => $statusFilter,
    'export' => 'csv',
]);
$exportUrl = 'index.php?' . http_build_query($queryArgs);

// Build localized print metadata
if ($startDate && $endDate) {
    $periodLabel = formatDateLong($startDate) . ' – ' . formatDateLong($endDate);
} elseif ($startDate) {
    $periodLabel = '>= ' . formatDateLong($startDate);
} elseif ($endDate) {
    $periodLabel = '<= ' . formatDateLong($endDate);
} else {
    $periodLabel = __('reports.print_all_dates');
}

$typeLabel = $typeFilter !== '' ? tVehicleType($typeFilter) : __('common.all');
$statusLabel = $statusFilter !== '' ? tStatus($statusFilter) : __('common.all');
$todayLong = formatDateLong(date('Y-m-d'));
$printedAt = $todayLong . ', ' . date('H:i') . ' WIB';
$printedBy = $currentUser['name'] ?? 'Administrator';
$docNo = 'DOC-RPT-' . date('Ymd');
?>

<!-- Report prints in A4 Landscape with zero browser URL/timestamp chrome -->
<style>
@media print {
    @page {
        size: A4 landscape;
        margin: 0;
    }
}
</style>

<!-- Screen Header (hidden when printing) -->
<div class="page-header no-print">
    <div>
        <h1 class="page-title"><?= e(__('nav.reports')) ?></h1>
        <p class="page-description"><?= e(__('reports.desc')) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e($exportUrl) ?>" class="btn-ui btn-ui-outline">
            <i data-lucide="download"></i>
            <span><?= e(__('reports.export_csv')) ?></span>
        </a>
        <button type="button" onclick="window.print()" class="btn-ui btn-ui-primary">
            <i data-lucide="printer"></i>
            <span><?= e(__('reports.print')) ?></span>
        </button>
    </div>
</div>

<!-- Filter Bar (screen only) -->
<div class="ui-card mb-4 no-print">
    <div class="ui-card-body py-3">
        <form action="index.php" method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="page" value="reports">
            <div class="col-6 col-md-2">
                <label class="form-label"><?= e(__('reports.start_date')) ?></label>
                <input type="date" name="start_date" value="<?= e($startDate) ?>" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label"><?= e(__('reports.end_date')) ?></label>
                <input type="date" name="end_date" value="<?= e($endDate) ?>" class="form-control">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label"><?= e(__('reports.vehicle_type')) ?></label>
                <select name="type" class="form-select">
                    <option value=""><?= e(__('common.all')) ?></option>
                    <option value="car" <?= $typeFilter === 'car' ? 'selected' : '' ?>><?= e(__('vehicle.type.car')) ?></option>
                    <option value="motorcycle" <?= $typeFilter === 'motorcycle' ? 'selected' : '' ?>><?= e(__('vehicle.type.motorcycle')) ?></option>
                    <option value="bus" <?= $typeFilter === 'bus' ? 'selected' : '' ?>><?= e(__('vehicle.type.bus')) ?></option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label"><?= e(__('common.status')) ?></label>
                <select name="status" class="form-select">
                    <option value=""><?= e(__('common.all')) ?></option>
                    <option value="ongoing" <?= $statusFilter === 'ongoing' ? 'selected' : '' ?>><?= e(__('status.ongoing')) ?></option>
                    <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>><?= e(__('status.completed')) ?></option>
                    <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>><?= e(__('status.cancelled')) ?></option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn-ui btn-ui-primary flex-grow-1"><?= e(__('common.apply')) ?></button>
                <?php if ($startDate || $endDate || $typeFilter || $statusFilter): ?>
                    <a href="index.php?page=reports" class="btn-ui btn-ui-outline btn-ui-icon" title="<?= e(__('common.reset')) ?>">
                        <i data-lucide="x"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Screen Summary KPI Cards (hidden on print; print uses flat formal summary table below) -->
<div class="row g-3 mb-4 no-print">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('reports.kpi.transactions')) ?></span>
                <i data-lucide="clipboard-list" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums"><?= (int) $recap['total_transactions'] ?></div>
            <div class="kpi-sub"><?= e(__('reports.kpi.transactions_sub')) ?></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('reports.kpi.rental_rev')) ?></span>
                <i data-lucide="trending-up" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums" style="font-size:20px;"><?= formatRupiah($recap['total_rental_revenue']) ?></div>
            <div class="kpi-sub"><?= e(__('reports.kpi.rental_rev_sub')) ?></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('reports.kpi.late_rev')) ?></span>
                <i data-lucide="clock" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums text-danger" style="font-size:20px;"><?= formatRupiah($recap['total_late_revenue']) ?></div>
            <div class="kpi-sub"><?= e(__('reports.kpi.late_rev_sub')) ?></div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('reports.kpi.total_rev')) ?></span>
                <i data-lucide="banknote" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums" style="font-size:20px;"><?= formatRupiah($recap['grand_revenue']) ?></div>
            <div class="kpi-sub"><?= e(__('reports.kpi.total_rev_sub')) ?></div>
        </div>
    </div>
</div>

<!-- Printable Formal Report Sheet -->
<div class="report-sheet">
    <!-- Print-Only Formal Letterhead & Centered Report Title -->
    <div class="print-only">
        <div class="report-letterhead">
            <div>
                <div class="report-brand-name"><?= e(__('app.company')) ?></div>
                <div class="report-brand-sub"><?= e(__('app.subtitle')) ?></div>
            </div>
            <div class="report-doc-meta tabular-nums">
                <div><?= e(__('reports.print_doc_no')) ?>: <strong><?= e($docNo) ?></strong></div>
                <div><?= e(__('reports.print_printed_at')) ?>: <?= e($printedAt) ?></div>
                <div><?= e(__('reports.print_printed_by')) ?>: <?= e($printedBy) ?></div>
            </div>
        </div>

        <div class="report-title-block">
            <h1 class="report-title-main"><?= e(__('reports.print_title')) ?></h1>
            <div class="report-title-filter">
                <?= e(__('reports.print_period')) ?>: <strong><?= e($periodLabel) ?></strong>
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <?= e(__('reports.vehicle_type')) ?>: <strong><?= e($typeLabel) ?></strong>
                &nbsp;&nbsp;|&nbsp;&nbsp;
                <?= e(__('common.status')) ?>: <strong><?= e($statusLabel) ?></strong>
            </div>
        </div>

        <!-- Flat Ruled Accounting Summary Strip -->
        <table class="report-summary-table">
            <tr>
                <td>
                    <div class="report-summary-label"><?= e(__('reports.kpi.transactions')) ?></div>
                    <div class="report-summary-value tabular-nums"><?= (int) $recap['total_transactions'] ?></div>
                </td>
                <td>
                    <div class="report-summary-label"><?= e(__('reports.kpi.rental_rev')) ?></div>
                    <div class="report-summary-value tabular-nums"><?= formatRupiah($recap['total_rental_revenue']) ?></div>
                </td>
                <td>
                    <div class="report-summary-label"><?= e(__('reports.kpi.late_rev')) ?></div>
                    <div class="report-summary-value tabular-nums"><?= formatRupiah($recap['total_late_revenue']) ?></div>
                </td>
                <td>
                    <div class="report-summary-label"><?= e(__('reports.kpi.total_rev')) ?></div>
                    <div class="report-summary-value tabular-nums"><?= formatRupiah($recap['grand_revenue']) ?></div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Report Table -->
    <div class="ui-card">
        <div class="ui-card-header no-print">
            <div>
                <h2 class="ui-card-title"><?= e(__('reports.table_title')) ?></h2>
                <p class="ui-card-desc"><?= e(__('reports.generated_on', ['date' => $printedAt])) ?></p>
            </div>
        </div>
        <div class="ui-card-body">
            <div class="ui-table-wrap">
                <table class="ui-table report-print-table">
                    <thead>
                        <tr>
                            <th class="text-center" style="width:32px;">No.</th>
                            <th><?= e(__('rentals.col.code')) ?></th>
                            <th><?= e(__('rentals.col.customer')) ?></th>
                            <th><?= e(__('rentals.col.vehicle')) ?></th>
                            <th><?= e(__('rentals.col.period')) ?></th>
                            <th class="text-end"><?= e(__('rentals.col.rental_cost')) ?></th>
                            <th class="text-end"><?= e(__('rentals.col.late_fee')) ?></th>
                            <th class="text-end"><?= e(__('rentals.col.total')) ?></th>
                            <th class="text-center"><?= e(__('common.status')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr>
                                <td colspan="9" class="ui-empty"><?= e(__('reports.empty')) ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($rows as $i => $r): ?>
                                <tr>
                                    <td class="text-center tabular-nums text-muted"><?= $i + 1 ?></td>
                                    <td class="tabular-nums print-nowrap" style="font-weight:500;">
                                        <?= e($r['rental_code']) ?>
                                    </td>
                                    <td>
                                        <div class="print-nowrap" style="font-weight:500;"><?= e($r['customer_name']) ?></div>
                                        <div style="font-size:11px;color:var(--muted-foreground);" class="tabular-nums print-nowrap">
                                            <?= e($r['customer_phone']) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="print-nowrap" style="font-weight:500;"><?= e($r['vehicle_name']) ?></div>
                                        <div style="font-size:11px;color:var(--muted-foreground);" class="print-nowrap">
                                            <?= e(tVehicleType($r['vehicle_type'])) ?> &middot; <?= e($r['license_plate']) ?>
                                        </div>
                                    </td>
                                    <td class="tabular-nums print-nowrap">
                                        <div><?= formatDate($r['rental_date'], 'd/m/Y') ?> &ndash; <?= formatDate($r['due_date'], 'd/m/Y') ?></div>
                                        <div style="font-size:11px;color:var(--muted-foreground);">
                                            <?= (int) $r['duration_days'] ?> <?= e(__('common.days')) ?>
                                        </div>
                                    </td>
                                    <td class="text-end tabular-nums print-nowrap"><?= formatRupiah($r['rental_cost']) ?></td>
                                    <td class="text-end tabular-nums print-nowrap <?= (int) $r['late_fee'] > 0 ? 'text-danger' : 'text-muted' ?>">
                                        <?= formatRupiah($r['late_fee']) ?>
                                    </td>
                                    <td class="text-end tabular-nums print-nowrap" style="font-weight:600;">
                                        <?= formatRupiah($r['total_cost']) ?>
                                    </td>
                                    <td class="text-center print-nowrap">
                                        <span class="<?= statusBadgeClass($r['status']) ?>"><?= e(tStatus($r['status'])) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="report-print-total-row" style="background-color:var(--bg-muted);font-weight:700;">
                                <td colspan="5" class="text-end"><?= e(__('reports.grand_total')) ?></td>
                                <td class="text-end tabular-nums print-nowrap"><?= formatRupiah($recap['total_rental_revenue']) ?></td>
                                <td class="text-end tabular-nums print-nowrap text-danger"><?= formatRupiah($recap['total_late_revenue']) ?></td>
                                <td class="text-end tabular-nums print-nowrap"><?= formatRupiah($recap['grand_revenue']) ?></td>
                                <td></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="report-footnote mt-2" style="font-size:11.5px;color:var(--muted-foreground);">
                <?= e(__('reports.print_note_cancelled')) ?>
            </div>
        </div>
    </div>

    <!-- Print-Only Formal Centered Signature Block -->
    <div class="print-only">
        <table class="report-signature-table">
            <tr>
                <td>
                    <div>&nbsp;</div>
                    <div><?= e(__('reports.print_prepared_by')) ?></div>
                    <div class="report-sign-space"></div>
                    <div class="report-sign-name"><?= e($printedBy) ?></div>
                    <div class="report-sign-role"><?= e(__('receipt.officer_dept')) ?></div>
                </td>
                <td>
                    <div><?= e(__('reports.print_location_date', ['date' => $todayLong])) ?></div>
                    <div><?= e(__('reports.print_approved_by')) ?></div>
                    <div class="report-sign-space"></div>
                    <div class="report-sign-name"><?= e(__('reports.print_manager')) ?></div>
                    <div class="report-sign-role"><?= e(__('app.company')) ?></div>
                </td>
            </tr>
        </table>
    </div>
</div>
