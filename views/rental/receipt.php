<?php

$rentalModel = new Rental($db);
$id = (int) ($_GET['id'] ?? 0);

$rental = $rentalModel->findById($id);
if (!$rental) {
    setFlash('error', __('msg.rental_not_found'));
    redirect('index.php?page=rentals');
}

// Reconstruct OOP object to show authentic terms & class label
$vehicleObj = VehicleFactory::create([
    'id' => $rental['vehicle_id'],
    'code' => $rental['vehicle_code'],
    'name' => $rental['vehicle_name'],
    'type' => $rental['vehicle_type'],
    'license_plate' => $rental['license_plate'],
    'year' => $rental['vehicle_year'],
    'daily_rate' => $rental['daily_rate_snapshot'],
    'capacity' => $rental['vehicle_capacity'],
    'status' => $rental['vehicle_status'],
]);

$today = date('Y-m-d');
$isOverdue = $rental['status'] === 'ongoing' && $rental['due_date'] < $today;
$displayStatus = $isOverdue ? 'overdue' : $rental['status'];
?>

<div class="page-header no-print">
    <div>
        <h1 class="page-title"><?= e(__('nav.receipt')) ?></h1>
        <p class="page-description">
            <?= e(__('receipt.desc', ['code' => $rental['rental_code'], 'name' => $rental['customer_name']])) ?>
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php?page=rentals" class="btn-ui btn-ui-outline">
            <i data-lucide="arrow-left"></i>
            <span><?= e(__('common.back')) ?></span>
        </a>
        <button type="button" onclick="window.print()" class="btn-ui btn-ui-primary">
            <i data-lucide="printer"></i>
            <span><?= e(__('receipt.print')) ?></span>
        </button>
    </div>
</div>

<div class="ui-card" style="max-width:860px;margin:0 auto;">
    <div class="ui-card-body p-4 p-md-5">
        <!-- Receipt Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-start pb-4 mb-4" style="border-bottom:1px solid var(--border);">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="sidebar-brand-icon">
                        <i data-lucide="car" style="width:16px;height:16px;"></i>
                    </span>
                    <h2 style="font-size:18px;margin:0;"><?= e(__('app.company')) ?></h2>
                </div>
                <div style="font-size:12.5px;color:var(--muted-foreground);"><?= e(__('receipt.official_subtitle')) ?></div>
            </div>
            <div class="text-md-end mt-2 mt-md-0">
                <div style="font-size:16px;font-weight:700;letter-spacing:-0.02em;"><?= e(__('receipt.badge_title')) ?></div>
                <div style="font-size:13px;color:var(--muted-foreground);" class="tabular-nums">
                    <?= e(__('receipt.code')) ?>: <strong style="color:var(--foreground);"><?= e($rental['rental_code']) ?></strong>
                </div>
                <div class="mt-1">
                    <span class="<?= statusBadgeClass($displayStatus) ?>"><?= e(tStatus($displayStatus)) ?></span>
                </div>
            </div>
        </div>

        <!-- Customer & Vehicle Metadata -->
        <div class="row g-3 mb-4 p-3 rounded-3" style="background-color:var(--bg-muted);border:1px solid var(--border);">
            <div class="col-md-6">
                <div style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--muted-foreground);margin-bottom:8px;">
                    <?= e(__('receipt.customer_section')) ?>
                </div>
                <div style="font-weight:600;font-size:14.5px;"><?= e($rental['customer_name']) ?></div>
                <div style="font-size:13px;color:var(--muted-foreground);" class="tabular-nums">
                    <?= e($rental['customer_code']) ?> &middot; <?= e($rental['customer_phone']) ?>
                </div>
                <div style="font-size:12.5px;color:var(--muted-foreground);margin-top:4px;" class="tabular-nums">
                    <?= e(__('receipt.customer_id')) ?>: <?= e($rental['id_card_number']) ?> &middot;
                    <?= e(__('receipt.customer_license')) ?>: <?= e(tLicense($rental['driver_license'])) ?>
                </div>
            </div>

            <div class="col-md-6">
                <div style="font-size:11.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--muted-foreground);margin-bottom:8px;">
                    <?= e(__('receipt.vehicle_section')) ?>
                </div>
                <div style="font-weight:600;font-size:14.5px;">
                    <?= e($rental['vehicle_name']) ?>
                    <span class="ms-1 <?= vehicleTypeBadgeClass($rental['vehicle_type']) ?>">
                        <?= e($vehicleObj->getTypeLabel()) ?>
                    </span>
                </div>
                <div style="font-size:13px;color:var(--muted-foreground);" class="tabular-nums">
                    <?= e($rental['vehicle_code']) ?> &middot; <?= e($rental['license_plate']) ?> &middot; <?= (int) $rental['vehicle_year'] ?>
                </div>
                <div style="font-size:12.5px;color:var(--muted-foreground);margin-top:4px;" class="tabular-nums">
                    <?= e(__('receipt.rental_period')) ?>:
                    <strong style="color:var(--foreground);">
                        <?= formatDate($rental['rental_date']) ?> &ndash; <?= formatDate($rental['due_date']) ?>
                    </strong>
                    (<?= (int) $rental['duration_days'] ?> <?= e(__('common.days')) ?>)
                    <?php if ($rental['return_date']): ?>
                        <br><?= e(__('receipt.return_date')) ?>: <?= formatDate($rental['return_date']) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Charge Breakdown -->
        <h3 style="font-size:13px;text-transform:uppercase;letter-spacing:0.04em;color:var(--muted-foreground);margin-bottom:10px;">
            <?= e(__('receipt.cost_breakdown')) ?>
        </h3>
        <div class="ui-table-wrap mb-4">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th><?= e(__('receipt.item')) ?></th>
                        <th><?= e(__('receipt.detail')) ?></th>
                        <th class="text-end"><?= e(__('receipt.amount')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="font-weight:500;"><?= e(__('receipt.item_base')) ?></td>
                        <td class="tabular-nums text-muted">
                            <?= formatRupiah($rental['daily_rate_snapshot']) ?> &times; <?= (int) $rental['duration_days'] ?> <?= e(__('common.days')) ?>
                        </td>
                        <td class="text-end tabular-nums"><?= formatRupiah($rental['base_cost']) ?></td>
                    </tr>

                    <?php if ((int) $rental['adjustment_amount'] < 0): ?>
                        <tr>
                            <td style="font-weight:500;" class="text-success"><?= e(__('receipt.item_discount')) ?></td>
                            <td class="text-muted"><?= e($vehicleObj->getRuleSummary()) ?></td>
                            <td class="text-end tabular-nums text-success">
                                -<?= formatRupiah(abs((int) $rental['adjustment_amount'])) ?>
                            </td>
                        </tr>
                    <?php elseif ((int) $rental['adjustment_amount'] > 0): ?>
                        <tr>
                            <td style="font-weight:500;"><?= e(__('receipt.item_driver')) ?></td>
                            <td class="tabular-nums text-muted">
                                <?= formatRupiah(Bus::DRIVER_FEE) ?> &times; <?= (int) $rental['duration_days'] ?> <?= e(__('common.days')) ?>
                            </td>
                            <td class="text-end tabular-nums">
                                +<?= formatRupiah($rental['adjustment_amount']) ?>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php if ((int) $rental['late_fee'] > 0): ?>
                        <tr>
                            <td style="font-weight:500;" class="text-danger"><?= e(__('receipt.item_late')) ?></td>
                            <td class="tabular-nums text-muted">
                                <?= (int) $rental['late_days'] ?> <?= e(__('common.days')) ?> &times; <?= formatRupiah($vehicleObj->calculateLateFee(1)) ?>
                            </td>
                            <td class="text-end tabular-nums text-danger">
                                +<?= formatRupiah($rental['late_fee']) ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Grand Total Box -->
        <div class="d-flex flex-wrap justify-content-between align-items-center p-3 px-4 rounded-3 mb-4"
             style="background-color:var(--primary);color:var(--primary-foreground);">
            <div>
                <div style="font-size:12px;opacity:0.75;text-transform:uppercase;letter-spacing:0.05em;">
                    <?= e(__('receipt.grand_total')) ?>
                </div>
                <div style="font-size:13px;opacity:0.85;">
                    <?= e(__('receipt.grand_formula')) ?>
                </div>
            </div>
            <div class="tabular-nums" style="font-size:24px;font-weight:700;letter-spacing:-0.02em;">
                <?= formatRupiah($rental['total_cost']) ?>
            </div>
        </div>

        <!-- Terms & Notes -->
        <div class="p-3 rounded-3 mb-5" style="background-color:var(--bg-muted);border:1px solid var(--border);font-size:12.5px;">
            <div style="font-weight:600;margin-bottom:4px;"><?= e(__('receipt.terms_title')) ?></div>
            <div style="color:#3f3f46;"><?= e($vehicleObj->getTerms()) ?>.</div>
            <?php if (!empty($rental['notes'])): ?>
                <div class="mt-2 pt-2" style="border-top:1px solid var(--border);color:var(--muted-foreground);">
                    <strong><?= e(__('common.notes')) ?>:</strong> <?= nl2br(e($rental['notes'])) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Signatures -->
        <div class="row pt-2">
            <div class="col-6">
                <div style="font-size:12.5px;color:var(--muted-foreground);"><?= e(__('receipt.renter_sign')) ?></div>
                <div style="height:56px;"></div>
                <div style="font-weight:600;"><?= e($rental['customer_name']) ?></div>
                <div style="font-size:12px;color:var(--muted-foreground);"><?= e($rental['customer_code']) ?></div>
            </div>
            <div class="col-6 text-end">
                <div style="font-size:12.5px;color:var(--muted-foreground);"><?= e(__('receipt.officer_sign')) ?></div>
                <div style="height:56px;"></div>
                <div style="font-weight:600;"><?= e($currentUser['name'] ?? 'Administrator') ?></div>
                <div style="font-size:12px;color:var(--muted-foreground);"><?= e(__('receipt.officer_dept')) ?></div>
            </div>
        </div>
    </div>
</div>
