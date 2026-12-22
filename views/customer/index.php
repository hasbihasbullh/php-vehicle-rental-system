<?php

$customerModel = new Customer($db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('index.php?page=customers');
    $action = input('action');

    try {
        if ($action === 'create' || $action === 'update') {
            $payload = [
                'customer_code' => input('customer_code'),
                'name' => input('name'),
                'phone' => input('phone'),
                'email' => input('email'),
                'id_card_number' => input('id_card_number'),
                'driver_license' => input('driver_license', 'none'),
                'address' => input('address'),
                'status' => input('status', 'active'),
            ];

            if (
                mb_strlen($payload['name']) < 3 ||
                !preg_match('/^[0-9+\-\s]{8,20}$/', $payload['phone']) ||
                mb_strlen($payload['id_card_number']) < 8
            ) {
                setFlash('error', __('msg.validation_failed'));
                redirect('index.php?page=customers');
            }

            if ($action === 'create') {
                $customerModel->create($payload);
                setFlash('success', __('msg.customer_created'));
            } else {
                $id = (int) input('id');
                $customerModel->update($id, $payload);
                setFlash('success', __('msg.customer_updated'));
            }
        } elseif ($action === 'delete') {
            $id = (int) input('id');
            $customerModel->delete($id);
            setFlash('success', __('msg.customer_deleted'));
        }
    } catch (PDOException $e) {
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        if ($driverCode === 1062) {
            setFlash('error', __('msg.customer_duplicate'));
        } elseif ($driverCode === 1451 || (string) $e->getCode() === '23000') {
            setFlash('error', __('msg.customer_delete_restricted'));
        } else {
            setFlash('error', __('msg.db_error'));
        }
    }

    redirect('index.php?page=customers');
}

$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$customers = $customerModel->getAll($search, $statusFilter);
$nextCode = $customerModel->generateNextCode();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= e(__('nav.customers')) ?></h1>
        <p class="page-description"><?= e(__('customers.desc')) ?></p>
    </div>
    <button type="button" class="btn-ui btn-ui-primary" onclick="openCustomerModal()">
        <i data-lucide="user-plus"></i>
        <span><?= e(__('customers.btn_add')) ?></span>
    </button>
</div>

<!-- Filter Bar -->
<div class="ui-card mb-3">
    <div class="ui-card-body py-3">
        <form method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="page" value="customers">
            <div class="col-12 col-md-6">
                <input type="text" name="q" value="<?= e($search) ?>" class="form-control"
                       placeholder="<?= e(__('customers.search_placeholder')) ?>">
            </div>
            <div class="col-8 col-md-3">
                <select name="status" class="form-select">
                    <option value=""><?= e(__('common.all')) ?> <?= e(__('common.status')) ?></option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>><?= e(__('status.active')) ?></option>
                    <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>><?= e(__('status.inactive')) ?></option>
                </select>
            </div>
            <div class="col-4 col-md-3 d-flex gap-1">
                <button type="submit" class="btn-ui btn-ui-primary flex-grow-1"><?= e(__('common.filter')) ?></button>
                <?php if ($search !== '' || $statusFilter !== ''): ?>
                    <a href="index.php?page=customers" class="btn-ui btn-ui-outline btn-ui-icon" title="<?= e(__('common.reset')) ?>">
                        <i data-lucide="x"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Customers Table -->
<div class="ui-card">
    <div class="ui-card-body">
        <div class="ui-table-wrap">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= e(__('customers.col.customer')) ?></th>
                        <th><?= e(__('customers.col.contact')) ?></th>
                        <th><?= e(__('customers.col.identity')) ?></th>
                        <th class="text-center"><?= e(__('customers.col.rentals')) ?></th>
                        <th><?= e(__('common.status')) ?></th>
                        <th class="text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="7" class="ui-empty"><?= e(__('customers.empty')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $i => $c): ?>
                            <?php $cJson = json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT); ?>
                            <tr>
                                <td class="tabular-nums text-muted"><?= $i + 1 ?></td>
                                <td>
                                    <div style="font-weight:500;"><?= e($c['name']) ?></div>
                                    <div style="font-size:12px;color:var(--muted-foreground);" class="tabular-nums">
                                        <?= e($c['customer_code']) ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="tabular-nums"><?= e($c['phone']) ?></div>
                                    <?php if (!empty($c['email'])): ?>
                                        <div style="font-size:12px;color:var(--muted-foreground);"><?= e($c['email']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="tabular-nums" style="font-size:13px;"><?= e($c['id_card_number']) ?></div>
                                    <span class="ui-badge ui-badge-neutral mt-1"><?= e(tLicense($c['driver_license'])) ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="ui-badge ui-badge-info tabular-nums"><?= (int) $c['rental_count'] ?></span>
                                </td>
                                <td>
                                    <span class="<?= statusBadgeClass($c['status']) ?>">
                                        <?= e(tStatus($c['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button"
                                                class="btn-ui btn-ui-outline btn-ui-sm"
                                                onclick='openCustomerModal(<?= $cJson ?>)'
                                                title="<?= e(__('common.edit')) ?>">
                                            <i data-lucide="pencil"></i>
                                        </button>
                                        <form method="POST" class="d-inline"
                                              onsubmit="return confirm('<?= e(__('customers.confirm_delete')) ?>')">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                            <button type="submit" class="btn-ui btn-ui-danger-outline btn-ui-sm" title="<?= e(__('common.delete')) ?>">
                                                <i data-lucide="trash-2"></i>
                                            </button>
                                        </form>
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

<!-- Add / Edit Customer Modal -->
<div class="modal fade" id="customerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" id="customerAction" value="create">
            <input type="hidden" name="id" id="customerId" value="">

            <div class="modal-header">
                <h5 class="modal-title" id="customerModalTitle"><?= e(__('customers.modal_add')) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-5">
                        <label class="form-label"><?= e(__('customers.field.code')) ?> *</label>
                        <input type="text" name="customer_code" id="cCode" class="form-control" value="<?= e($nextCode) ?>" required>
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label"><?= e(__('customers.field.status')) ?></label>
                        <select name="status" id="cStatus" class="form-select">
                            <option value="active"><?= e(__('status.active')) ?></option>
                            <option value="inactive"><?= e(__('status.inactive')) ?></option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?= e(__('customers.field.name')) ?> *</label>
                        <input type="text" name="name" id="cName" class="form-control" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label"><?= e(__('customers.field.phone')) ?> *</label>
                        <input type="text" name="phone" id="cPhone" class="form-control" placeholder="081234567890" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label"><?= e(__('customers.field.email')) ?></label>
                        <input type="email" name="email" id="cEmail" class="form-control" placeholder="name@example.com">
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label"><?= e(__('customers.field.id_card')) ?> *</label>
                        <input type="text" name="id_card_number" id="cIdCard" class="form-control" placeholder="327301..." required>
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label"><?= e(__('customers.field.license')) ?></label>
                        <select name="driver_license" id="cLicense" class="form-select">
                            <option value="sim_a"><?= e(__('license.sim_a')) ?></option>
                            <option value="sim_c"><?= e(__('license.sim_c')) ?></option>
                            <option value="sim_b1"><?= e(__('license.sim_b1')) ?></option>
                            <option value="sim_b2"><?= e(__('license.sim_b2')) ?></option>
                            <option value="none"><?= e(__('license.none')) ?></option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?= e(__('customers.field.address')) ?></label>
                        <textarea name="address" id="cAddress" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-ui btn-ui-outline" data-bs-dismiss="modal"><?= e(__('common.cancel')) ?></button>
                <button type="submit" class="btn-ui btn-ui-primary" id="customerSubmitBtn"><?= e(__('common.save')) ?></button>
            </div>
        </form>
    </div>
</div>

<script>
const defaultNextCustomerCode = <?= json_encode($nextCode) ?>;

function openCustomerModal(data = null) {
    const modal = new bootstrap.Modal(document.getElementById('customerModal'));

    if (data) {
        document.getElementById('customerModalTitle').textContent = <?= json_encode(__('customers.modal_edit')) ?>;
        document.getElementById('customerSubmitBtn').textContent = <?= json_encode(__('common.update')) ?>;
        document.getElementById('customerAction').value = 'update';
        document.getElementById('customerId').value = data.id;
        document.getElementById('cCode').value = data.customer_code;
        document.getElementById('cName').value = data.name;
        document.getElementById('cPhone').value = data.phone;
        document.getElementById('cEmail').value = data.email || '';
        document.getElementById('cIdCard').value = data.id_card_number;
        document.getElementById('cLicense').value = data.driver_license || 'none';
        document.getElementById('cAddress').value = data.address || '';
        document.getElementById('cStatus').value = data.status || 'active';
    } else {
        document.getElementById('customerModalTitle').textContent = <?= json_encode(__('customers.modal_add')) ?>;
        document.getElementById('customerSubmitBtn').textContent = <?= json_encode(__('common.save')) ?>;
        document.getElementById('customerAction').value = 'create';
        document.getElementById('customerId').value = '';
        document.getElementById('cCode').value = defaultNextCustomerCode;
        document.getElementById('cName').value = '';
        document.getElementById('cPhone').value = '';
        document.getElementById('cEmail').value = '';
        document.getElementById('cIdCard').value = '';
        document.getElementById('cLicense').value = 'sim_a';
        document.getElementById('cAddress').value = '';
        document.getElementById('cStatus').value = 'active';
    }

    modal.show();
}
</script>
