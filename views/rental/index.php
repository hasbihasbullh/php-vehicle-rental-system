<?php

$rentalModel = new Rental($db);

// Handle Return & Cancel POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('index.php?page=rentals');
    $action = input('action');

    try {
        if ($action === 'return') {
            $id = (int) input('id');
            $returnDate = input('return_date');
            $returnNotes = input('return_notes');

            $dt = DateTime::createFromFormat('Y-m-d', $returnDate);
            if (!$id || !$dt || $dt->format('Y-m-d') !== $returnDate) {
                throw new RuntimeException(__('msg.validation_failed'));
            }

            $result = $rentalModel->returnVehicle($id, $returnDate, $returnNotes);
            setFlash('success', __('msg.rental_returned', [
                'days' => $result['late_days'],
                'fine' => formatRupiah($result['late_fee']),
            ]));
        } elseif ($action === 'cancel') {
            $id = (int) input('id');
            $rentalModel->cancelRental($id);
            setFlash('success', __('msg.rental_cancelled'));
        }
    } catch (RuntimeException $e) {
        setFlash('error', $e->getMessage());
    } catch (PDOException $e) {
        setFlash('error', __('msg.db_error'));
    }

    redirect('index.php?page=rentals');
}

$statusFilter = $_GET['status'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$search = trim($_GET['q'] ?? '');

$rentals = $rentalModel->getHistory($statusFilter, $typeFilter, $search);
$today = date('Y-m-d');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= e(__('nav.rentals')) ?></h1>
        <p class="page-description"><?= e(__('rentals.desc')) ?></p>
    </div>
    <a href="index.php?page=rental-create" class="btn-ui btn-ui-primary">
        <i data-lucide="plus"></i>
        <span><?= e(__('rentals.btn_new')) ?></span>
    </a>
</div>

<!-- Filter Bar -->
<div class="ui-card mb-3">
    <div class="ui-card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="page" value="rentals">
            <div class="col-12 col-md-4">
                <input type="text" name="q" value="<?= e($search) ?>" class="form-control"
                       placeholder="<?= e(__('rentals.search_placeholder')) ?>">
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select">
                    <option value=""><?= e(__('common.all')) ?> <?= e(__('common.status')) ?></option>
                    <option value="ongoing" <?= $statusFilter === 'ongoing' ? 'selected' : '' ?>><?= e(__('status.ongoing')) ?></option>
                    <option value="overdue" <?= $statusFilter === 'overdue' ? 'selected' : '' ?>><?= e(__('status.overdue')) ?></option>
                    <option value="completed" <?= $statusFilter === 'completed' ? 'selected' : '' ?>><?= e(__('status.completed')) ?></option>
                    <option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>><?= e(__('status.cancelled')) ?></option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="type" class="form-select">
                    <option value=""><?= e(__('common.all')) ?> <?= e(__('vehicles.col.type')) ?></option>
                    <option value="car" <?= $typeFilter === 'car' ? 'selected' : '' ?>><?= e(__('vehicle.type.car')) ?></option>
                    <option value="motorcycle" <?= $typeFilter === 'motorcycle' ? 'selected' : '' ?>><?= e(__('vehicle.type.motorcycle')) ?></option>
                    <option value="bus" <?= $typeFilter === 'bus' ? 'selected' : '' ?>><?= e(__('vehicle.type.bus')) ?></option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn-ui btn-ui-primary flex-grow-1"><?= e(__('common.filter')) ?></button>
                <?php if ($statusFilter !== '' || $typeFilter !== '' || $search !== ''): ?>
                    <a href="index.php?page=rentals" class="btn-ui btn-ui-outline btn-ui-icon" title="<?= e(__('common.reset')) ?>">
                        <i data-lucide="x"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Rentals Table -->
<div class="ui-card">
    <div class="ui-card-body">
        <div class="ui-table-wrap">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th><?= e(__('rentals.col.code')) ?></th>
                        <th><?= e(__('rentals.col.customer')) ?></th>
                        <th><?= e(__('rentals.col.vehicle')) ?></th>
                        <th><?= e(__('rentals.col.period')) ?></th>
                        <th class="text-end"><?= e(__('rentals.col.rental_cost')) ?></th>
                        <th class="text-end"><?= e(__('rentals.col.late_fee')) ?></th>
                        <th class="text-end"><?= e(__('rentals.col.total')) ?></th>
                        <th><?= e(__('common.status')) ?></th>
                        <th class="text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rentals)): ?>
                        <tr>
                            <td colspan="9" class="ui-empty"><?= e(__('rentals.empty')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rentals as $row): ?>
                            <?php
                            $isOverdue = $row['status'] === 'ongoing' && $row['due_date'] < $today;
                            $displayStatus = $isOverdue ? 'overdue' : $row['status'];

                            // Instantiate OOP object to expose exact per-day late fee for the modal preview
                            $vObj = VehicleFactory::create([
                                'id' => $row['vehicle_id'],
                                'code' => $row['vehicle_code'],
                                'name' => $row['vehicle_name'],
                                'type' => $row['vehicle_type'],
                                'license_plate' => $row['license_plate'],
                                'year' => $row['vehicle_year'],
                                'daily_rate' => $row['daily_rate_snapshot'],
                                'capacity' => $row['vehicle_capacity'],
                                'status' => 'rented',
                            ]);

                            $returnPayload = json_encode([
                                'id' => (int) $row['id'],
                                'rental_code' => $row['rental_code'],
                                'vehicle_name' => $row['vehicle_name'],
                                'customer_name' => $row['customer_name'],
                                'rental_date' => $row['rental_date'],
                                'due_date' => $row['due_date'],
                                'rental_cost' => (int) $row['rental_cost'],
                                'late_fee_per_day' => $vObj->calculateLateFee(1),
                            ], JSON_HEX_APOS | JSON_HEX_QUOT);
                            ?>
                            <tr>
                                <td class="tabular-nums" style="font-weight:500;">
                                    <?= e($row['rental_code']) ?>
                                </td>
                                <td>
                                    <div style="font-weight:500;"><?= e($row['customer_name']) ?></div>
                                    <div style="font-size:12px;color:var(--muted-foreground);" class="tabular-nums">
                                        <?= e($row['customer_phone']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="font-weight:500;"><?= e($row['vehicle_name']) ?></div>
                                    <div style="font-size:12px;color:var(--muted-foreground);">
                                        <?= e(tVehicleType($row['vehicle_type'])) ?> &middot; <?= e($row['license_plate']) ?>
                                    </div>
                                </td>
                                <td class="tabular-nums">
                                    <div><?= formatDate($row['rental_date']) ?> &ndash; <?= formatDate($row['due_date']) ?></div>
                                    <div style="font-size:12px;color:var(--muted-foreground);">
                                        <?= (int) $row['duration_days'] ?> <?= e(__('common.days')) ?>
                                        <?php if ($row['return_date']): ?>
                                            &middot; <?= e(__('rentals.returned_on', ['date' => formatDate($row['return_date'])])) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-end tabular-nums"><?= formatRupiah($row['rental_cost']) ?></td>
                                <td class="text-end tabular-nums <?= (int) $row['late_fee'] > 0 ? 'text-danger fw-medium' : 'text-muted' ?>">
                                    <?= formatRupiah($row['late_fee']) ?>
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
                                    <div class="d-inline-flex gap-1">
                                        <?php if ($row['status'] === 'ongoing'): ?>
                                            <button type="button"
                                                    class="btn-ui btn-ui-success-outline btn-ui-sm"
                                                    onclick='openReturnModal(<?= $returnPayload ?>)'>
                                                <i data-lucide="corner-down-left"></i>
                                                <span><?= e(__('rentals.btn_return')) ?></span>
                                            </button>
                                            <form method="POST" class="d-inline"
                                                  onsubmit="return confirm('<?= e(__('rentals.confirm_cancel')) ?>')">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="cancel">
                                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                                <button type="submit" class="btn-ui btn-ui-danger-outline btn-ui-sm" title="<?= e(__('rentals.btn_cancel')) ?>">
                                                    <i data-lucide="x"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <a href="index.php?page=receipt&id=<?= (int) $row['id'] ?>"
                                           class="btn-ui btn-ui-outline btn-ui-sm"
                                           title="<?= e(__('rentals.btn_receipt')) ?>">
                                            <i data-lucide="receipt"></i>
                                            <span><?= e(__('rentals.btn_receipt')) ?></span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Return Vehicle Modal -->
<div class="modal fade" id="returnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="return">
            <input type="hidden" name="id" id="returnRentalId" value="">

            <div class="modal-header">
                <h5 class="modal-title"><?= e(__('rentals.return_modal_title')) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="p-3 rounded-3 mb-3" style="background-color:var(--bg-muted);border:1px solid var(--border);">
                    <div style="font-weight:600;" id="returnSummaryTitle"></div>
                    <div style="font-size:12.5px;color:var(--muted-foreground);" id="returnSummarySub"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label"><?= e(__('rentals.return_date')) ?> *</label>
                    <input type="date" name="return_date" id="returnDateInput" class="form-control" value="<?= $today ?>" required>
                </div>

                <div class="p-3 rounded-3 mb-3" style="background-color:var(--bg-muted);border:1px solid var(--border);">
                    <div class="d-flex justify-content-between mb-1" style="font-size:13px;">
                        <span class="text-muted"><?= e(__('rentals.return_preview_late')) ?></span>
                        <span class="tabular-nums fw-medium" id="previewLateDays">0</span>
                    </div>
                    <div class="d-flex justify-content-between mb-1" style="font-size:13px;">
                        <span class="text-muted"><?= e(__('rentals.return_preview_fine')) ?></span>
                        <span class="tabular-nums text-danger fw-medium" id="previewLateFee">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between pt-2 mt-2" style="border-top:1px solid var(--border);font-weight:600;">
                        <span><?= e(__('rentals.return_preview_total')) ?></span>
                        <span class="tabular-nums" id="previewFinalTotal">Rp 0</span>
                    </div>
                </div>

                <div>
                    <label class="form-label"><?= e(__('rentals.return_notes')) ?></label>
                    <textarea name="return_notes" class="form-control" rows="2"
                              placeholder="<?= e(__('rentals.return_notes_placeholder')) ?>"></textarea>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-ui btn-ui-outline" data-bs-dismiss="modal"><?= e(__('common.cancel')) ?></button>
                <button type="submit" class="btn-ui btn-ui-primary"><?= e(__('rentals.return_submit')) ?></button>
            </div>
        </form>
    </div>
</div>

<script>
let activeReturnData = null;
const daysLabel = <?= json_encode(__('common.days')) ?>;

function formatRp(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
}

function updateReturnPreview() {
    if (!activeReturnData) return;
    const returnVal = document.getElementById('returnDateInput').value;
    if (!returnVal) return;

    const due = new Date(activeReturnData.due_date + 'T00:00:00');
    const ret = new Date(returnVal + 'T00:00:00');
    const diffMs = ret - due;
    const lateDays = diffMs > 0 ? Math.floor(diffMs / 86400000) : 0;
    const lateFee = lateDays * activeReturnData.late_fee_per_day;
    const total = activeReturnData.rental_cost + lateFee;

    document.getElementById('previewLateDays').textContent = lateDays + ' ' + daysLabel;
    document.getElementById('previewLateFee').textContent = formatRp(lateFee);
    document.getElementById('previewFinalTotal').textContent = formatRp(total);
}

function openReturnModal(data) {
    activeReturnData = data;
    document.getElementById('returnRentalId').value = data.id;
    document.getElementById('returnSummaryTitle').textContent = data.rental_code + ' — ' + data.vehicle_name;
    document.getElementById('returnSummarySub').textContent = data.customer_name + ' · Due: ' + data.due_date;

    const dateInput = document.getElementById('returnDateInput');
    dateInput.min = data.rental_date;
    dateInput.value = <?= json_encode($today) ?> < data.rental_date ? data.rental_date : <?= json_encode($today) ?>;

    updateReturnPreview();
    new bootstrap.Modal(document.getElementById('returnModal')).show();
}

document.getElementById('returnDateInput')?.addEventListener('change', updateReturnPreview);
</script>
