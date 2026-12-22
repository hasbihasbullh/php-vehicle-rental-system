<?php

$vehicleManager = new VehicleManager($db);

// Handle POST Actions (Create, Update, Toggle Maintenance, Delete, Gallery Upload/Primary/Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('index.php?page=vehicles');
    $action = input('action');
    $redirectUrl = 'index.php?page=vehicles';

    try {
        if ($action === 'create' || $action === 'update') {
            $payload = [
                'code' => input('code'),
                'name' => input('name'),
                'type' => input('type'),
                'license_plate' => input('license_plate'),
                'year' => input('year'),
                'daily_rate' => input('daily_rate'),
                'capacity' => input('capacity'),
                'status' => input('status', 'available'),
                'notes' => input('notes'),
            ];

            if (
                $payload['code'] === '' ||
                $payload['name'] === '' ||
                !in_array($payload['type'], ['car', 'motorcycle', 'bus'], true) ||
                $payload['license_plate'] === '' ||
                (int) $payload['year'] < 1990 ||
                (int) $payload['daily_rate'] <= 0 ||
                (int) $payload['capacity'] <= 0
            ) {
                setFlash('error', __('msg.validation_failed'));
                redirect($redirectUrl);
            }

            if ($action === 'create') {
                $targetId = $vehicleManager->create($payload);
                $baseMsg = __('msg.vehicle_created');
            } else {
                $targetId = (int) input('id');
                $vehicleManager->update($targetId, $payload);
                $baseMsg = __('msg.vehicle_updated');
            }

            // Process optional multi-image upload alongside vehicle save
            if (!empty($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                $uploadRes = $vehicleManager->uploadImages($targetId, $_FILES['images']);
                if (!empty($uploadRes['errors'])) {
                    $extra = implode(' ', $uploadRes['errors']);
                    setFlash('warning', $baseMsg . ' ' . $extra);
                } elseif ($uploadRes['uploaded'] > 0) {
                    setFlash('success', $baseMsg . ' ' . __('msg.image_uploaded', ['count' => $uploadRes['uploaded']]));
                } else {
                    setFlash('success', $baseMsg);
                }
            } else {
                setFlash('success', $baseMsg);
            }
        } elseif ($action === 'upload_images') {
            $vehicleId = (int) input('vehicle_id');
            $redirectUrl = 'index.php?page=vehicles&gallery=' . $vehicleId;

            if (empty($_FILES['images']) || empty($_FILES['images']['name'][0])) {
                setFlash('error', __('msg.image_none_selected'));
                redirect($redirectUrl);
            }

            $uploadRes = $vehicleManager->uploadImages($vehicleId, $_FILES['images']);
            if ($uploadRes['uploaded'] > 0 && empty($uploadRes['errors'])) {
                setFlash('success', __('msg.image_uploaded', ['count' => $uploadRes['uploaded']]));
            } elseif ($uploadRes['uploaded'] > 0 && !empty($uploadRes['errors'])) {
                setFlash('warning', __('msg.image_uploaded', ['count' => $uploadRes['uploaded']]) . ' ' . implode(' ', $uploadRes['errors']));
            } else {
                setFlash('error', !empty($uploadRes['errors']) ? implode(' ', $uploadRes['errors']) : __('msg.image_none_selected'));
            }
        } elseif ($action === 'set_primary_image') {
            $vehicleId = (int) input('vehicle_id');
            $imageId = (int) input('image_id');
            $redirectUrl = 'index.php?page=vehicles&gallery=' . $vehicleId;

            $vehicleManager->setPrimaryImage($vehicleId, $imageId);
            setFlash('success', __('msg.image_primary_set'));
        } elseif ($action === 'delete_image') {
            $vehicleId = (int) input('vehicle_id');
            $imageId = (int) input('image_id');
            $redirectUrl = 'index.php?page=vehicles&gallery=' . $vehicleId;

            $vehicleManager->deleteImage($vehicleId, $imageId);
            setFlash('success', __('msg.image_deleted'));
        } elseif ($action === 'toggle_maintenance') {
            $id = (int) input('id');
            $toMaintenance = input('to_maintenance') === '1';
            $newStatus = $vehicleManager->setMaintenance($id, $toMaintenance);
            setFlash('success', $newStatus === 'maintenance'
                ? __('msg.vehicle_maintenance_on')
                : __('msg.vehicle_maintenance_off'));
        } elseif ($action === 'delete') {
            $id = (int) input('id');
            $vehicleManager->delete($id);
            setFlash('success', __('msg.vehicle_deleted'));
        }
    } catch (RuntimeException $e) {
        setFlash('error', $e->getMessage());
    } catch (PDOException $e) {
        $code = (string) $e->getCode();
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        if ($driverCode === 1062) {
            setFlash('error', __('msg.vehicle_duplicate'));
        } elseif ($driverCode === 1451 || $code === '23000') {
            setFlash('error', __('msg.vehicle_delete_restricted'));
        } else {
            setFlash('error', __('msg.db_error'));
        }
    }

    redirect($redirectUrl);
}

// Filters
$typeFilter = $_GET['type'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');
$openGalleryId = (int) ($_GET['gallery'] ?? 0);

$vehicles = $vehicleManager->getAll($typeFilter, $statusFilter, $search);
$stats = $vehicleManager->getStats();

// Build gallery lookup map for JS modal
$galleryMap = [];
foreach ($vehicles as $v) {
    $galleryMap[$v->getId()] = [
        'id' => $v->getId(),
        'code' => $v->getCode(),
        'name' => $v->getName(),
        'plate' => $v->getLicensePlate(),
        'type_label' => $v->getTypeLabel(),
        'images' => array_map(fn($img) => [
            'id' => (int) $img['id'],
            'path' => (string) $img['image_path'],
            'is_primary' => !empty($img['is_primary']),
        ], $v->getImages()),
    ];
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= e(__('nav.vehicles')) ?></h1>
        <p class="page-description"><?= e(__('vehicles.desc')) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="index.php?page=simulator" class="btn-ui btn-ui-outline">
            <i data-lucide="calculator"></i>
            <span><?= e(__('nav.simulator')) ?></span>
        </a>
        <button type="button" class="btn-ui btn-ui-primary" onclick="openVehicleModal()">
            <i data-lucide="plus"></i>
            <span><?= e(__('vehicles.btn_add')) ?></span>
        </button>
    </div>
</div>

<!-- Fleet Summary KPIs -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('dashboard.kpi.fleet')) ?></span>
                <i data-lucide="layers" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums"><?= $stats['total'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('status.available')) ?></span>
                <i data-lucide="check-circle-2" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums text-success"><?= $stats['available'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('status.rented')) ?></span>
                <i data-lucide="key-round" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums text-warning"><?= $stats['rented'] ?></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card">
            <div class="kpi-top">
                <span class="kpi-label"><?= e(__('status.maintenance')) ?></span>
                <i data-lucide="wrench" class="kpi-icon"></i>
            </div>
            <div class="kpi-value tabular-nums text-secondary"><?= $stats['maintenance'] ?></div>
        </div>
    </div>
</div>

<!-- Filter & Search Bar -->
<div class="ui-card mb-3">
    <div class="ui-card-body py-3">
        <form action="index.php" method="GET" class="row g-2 align-items-center">
            <input type="hidden" name="page" value="vehicles">
            <div class="col-12 col-md-4">
                <input type="text" name="q" value="<?= e($search) ?>" class="form-control"
                       placeholder="<?= e(__('vehicles.search_placeholder')) ?>">
            </div>
            <div class="col-6 col-md-3">
                <select name="type" class="form-select">
                    <option value=""><?= e(__('common.all')) ?> <?= e(__('vehicles.col.type')) ?></option>
                    <option value="car" <?= $typeFilter === 'car' ? 'selected' : '' ?>><?= e(__('vehicle.type.car')) ?></option>
                    <option value="motorcycle" <?= $typeFilter === 'motorcycle' ? 'selected' : '' ?>><?= e(__('vehicle.type.motorcycle')) ?></option>
                    <option value="bus" <?= $typeFilter === 'bus' ? 'selected' : '' ?>><?= e(__('vehicle.type.bus')) ?></option>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select">
                    <option value=""><?= e(__('common.all')) ?> <?= e(__('common.status')) ?></option>
                    <option value="available" <?= $statusFilter === 'available' ? 'selected' : '' ?>><?= e(__('status.available')) ?></option>
                    <option value="rented" <?= $statusFilter === 'rented' ? 'selected' : '' ?>><?= e(__('status.rented')) ?></option>
                    <option value="maintenance" <?= $statusFilter === 'maintenance' ? 'selected' : '' ?>><?= e(__('status.maintenance')) ?></option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn-ui btn-ui-primary flex-grow-1"><?= e(__('common.filter')) ?></button>
                <?php if ($typeFilter !== '' || $statusFilter !== '' || $search !== ''): ?>
                    <a href="index.php?page=vehicles" class="btn-ui btn-ui-outline btn-ui-icon" title="<?= e(__('common.reset')) ?>">
                        <i data-lucide="x"></i>
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Vehicle Table -->
<div class="ui-card">
    <div class="ui-card-body">
        <div class="ui-table-wrap">
            <table class="ui-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th><?= e(__('vehicles.col.vehicle')) ?></th>
                        <th><?= e(__('vehicles.col.type')) ?></th>
                        <th><?= e(__('vehicles.col.specs')) ?></th>
                        <th class="text-end"><?= e(__('vehicles.col.rate')) ?></th>
                        <th class="text-end"><?= e(__('vehicles.col.est3')) ?></th>
                        <th><?= e(__('common.status')) ?></th>
                        <th class="text-end"><?= e(__('common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vehicles)): ?>
                        <tr>
                            <td colspan="8" class="ui-empty"><?= e(__('vehicles.empty')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($vehicles as $i => $v): ?>
                            <?php
                            $primaryImg = $v->getPrimaryImagePath();
                            $imgCount = $v->getImageCount();
                            $vJson = json_encode([
                                'id' => $v->getId(),
                                'code' => $v->getCode(),
                                'name' => $v->getName(),
                                'type' => $v->getType(),
                                'license_plate' => $v->getLicensePlate(),
                                'year' => $v->getYear(),
                                'daily_rate' => $v->getDailyRate(),
                                'capacity' => $v->getCapacity(),
                                'status' => $v->getStatus(),
                                'notes' => $v->getNotes(),
                                'image_count' => $imgCount,
                            ], JSON_HEX_APOS | JSON_HEX_QUOT);
                            ?>
                            <tr>
                                <td class="tabular-nums text-muted"><?= $i + 1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button"
                                                class="vehicle-thumb-btn"
                                                onclick="openGalleryModal(<?= $v->getId() ?>)"
                                                title="<?= e(__('vehicles.btn_gallery')) ?>">
                                            <?php if ($primaryImg): ?>
                                                <img src="<?= e($primaryImg) ?>" alt="<?= e($v->getName()) ?>">
                                                <?php if ($imgCount > 1): ?>
                                                    <span class="vehicle-thumb-count"><?= $imgCount ?></span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <i data-lucide="<?= e($v->getIcon()) ?>" style="width:16px;height:16px;"></i>
                                            <?php endif; ?>
                                        </button>
                                        <div>
                                            <div style="font-weight:500;"><?= e($v->getName()) ?></div>
                                            <div style="font-size:12px;color:var(--muted-foreground);" class="tabular-nums">
                                                <?= e($v->getCode()) ?> &middot; <?= e($v->getLicensePlate()) ?>
                                                <?php if ($imgCount > 0): ?>
                                                    &middot; <?= e(__('vehicles.photo_count', ['count' => $imgCount])) ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="<?= vehicleTypeBadgeClass($v->getType()) ?>">
                                        <?= e($v->getTypeLabel()) ?>
                                    </span>
                                </td>
                                <td class="tabular-nums">
                                    <?= $v->getYear() ?> &middot; <?= $v->getCapacity() ?> <?= e(__('common.people')) ?>
                                </td>
                                <td class="text-end tabular-nums"><?= formatRupiah($v->getDailyRate()) ?></td>
                                <td class="text-end tabular-nums" style="font-weight:600;">
                                    <?= formatRupiah($v->calculateCost(3)) ?>
                                </td>
                                <td>
                                    <span class="<?= statusBadgeClass($v->getStatus()) ?>">
                                        <?= e(tStatus($v->getStatus())) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex gap-1">
                                        <?php if ($v->isAvailable()): ?>
                                            <a href="index.php?page=rental-create&vehicle_id=<?= $v->getId() ?>"
                                               class="btn-ui btn-ui-primary btn-ui-sm">
                                                <i data-lucide="key-round"></i>
                                                <span><?= e(__('vehicles.btn_rent')) ?></span>
                                            </a>
                                        <?php endif; ?>

                                        <button type="button"
                                                class="btn-ui btn-ui-outline btn-ui-sm"
                                                onclick="openGalleryModal(<?= $v->getId() ?>)"
                                                title="<?= e(__('vehicles.btn_gallery')) ?>">
                                            <i data-lucide="images"></i>
                                        </button>

                                        <?php if (!$v->isRented()): ?>
                                            <form method="POST" class="d-inline">
                                                <?= csrfField() ?>
                                                <input type="hidden" name="action" value="toggle_maintenance">
                                                <input type="hidden" name="id" value="<?= $v->getId() ?>">
                                                <input type="hidden" name="to_maintenance" value="<?= $v->isUnderMaintenance() ? '0' : '1' ?>">
                                                <button type="submit"
                                                        class="btn-ui <?= $v->isUnderMaintenance() ? 'btn-ui-success-outline' : 'btn-ui-warning-outline' ?> btn-ui-sm"
                                                        title="<?= e($v->isUnderMaintenance() ? __('vehicles.btn_activate') : __('vehicles.btn_maintenance')) ?>">
                                                    <i data-lucide="<?= $v->isUnderMaintenance() ? 'check' : 'wrench' ?>"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <button type="button"
                                                class="btn-ui btn-ui-outline btn-ui-sm"
                                                onclick='openVehicleModal(<?= $vJson ?>)'
                                                title="<?= e(__('common.edit')) ?>">
                                            <i data-lucide="pencil"></i>
                                        </button>

                                        <form method="POST" class="d-inline"
                                              onsubmit="return confirm('<?= e(__('vehicles.confirm_delete')) ?>')">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $v->getId() ?>">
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

<!-- Add / Edit Vehicle Modal -->
<div class="modal fade" id="vehicleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <?= csrfField() ?>
            <input type="hidden" name="action" id="vehicleAction" value="create">
            <input type="hidden" name="id" id="vehicleId" value="">

            <div class="modal-header">
                <h5 class="modal-title" id="vehicleModalTitle"><?= e(__('vehicles.modal_add')) ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-sm-5">
                        <label class="form-label"><?= e(__('vehicles.field.code')) ?> *</label>
                        <input type="text" name="code" id="vCode" class="form-control" placeholder="CAR-004" required>
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label"><?= e(__('vehicles.field.type')) ?> *</label>
                        <select name="type" id="vType" class="form-select" required>
                            <option value="car"><?= e(__('vehicle.type.car')) ?></option>
                            <option value="motorcycle"><?= e(__('vehicle.type.motorcycle')) ?></option>
                            <option value="bus"><?= e(__('vehicle.type.bus')) ?></option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?= e(__('vehicles.field.name')) ?> *</label>
                        <input type="text" name="name" id="vName" class="form-control" placeholder="Toyota Veloz 1.5 Q" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label"><?= e(__('vehicles.field.plate')) ?> *</label>
                        <input type="text" name="license_plate" id="vPlate" class="form-control" placeholder="B 1234 XYZ" required>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label"><?= e(__('vehicles.field.year')) ?> *</label>
                        <input type="number" name="year" id="vYear" class="form-control" min="1990" max="2030" value="<?= date('Y') ?>" required>
                    </div>
                    <div class="col-sm-3">
                        <label class="form-label"><?= e(__('vehicles.field.capacity')) ?> *</label>
                        <input type="number" name="capacity" id="vCapacity" class="form-control" min="1" max="80" value="5" required>
                    </div>
                    <div class="col-sm-7">
                        <label class="form-label"><?= e(__('vehicles.field.rate')) ?> *</label>
                        <input type="number" name="daily_rate" id="vRate" class="form-control" min="10000" step="5000" value="350000" required>
                    </div>
                    <div class="col-sm-5" id="vStatusWrap">
                        <label class="form-label"><?= e(__('vehicles.field.status')) ?></label>
                        <select name="status" id="vStatus" class="form-select">
                            <option value="available"><?= e(__('status.available')) ?></option>
                            <option value="maintenance"><?= e(__('status.maintenance')) ?></option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label"><?= e(__('vehicles.field.notes')) ?></label>
                        <textarea name="notes" id="vNotes" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-12">
                        <label for="vImagesInput" class="form-label">
                            <?= e(__('vehicles.field.images')) ?>
                            <span class="text-muted fw-normal">(<?= e(__('common.optional')) ?>)</span>
                        </label>
                        <input type="file"
                               id="vImagesInput"
                               name="images[]"
                               class="form-control"
                               accept="image/jpeg,image/png,image/webp"
                               multiple>
                        <div style="font-size:12px;color:var(--muted-foreground);margin-top:4px;">
                            <?= e(__('vehicles.field.images_hint', ['max' => VehicleManager::MAX_IMAGES_PER_VEHICLE])) ?>
                        </div>
                        <div id="vImagesPreview" class="upload-preview-strip"></div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-ui btn-ui-outline" data-bs-dismiss="modal"><?= e(__('common.cancel')) ?></button>
                <button type="submit" class="btn-ui btn-ui-primary" id="vehicleSubmitBtn"><?= e(__('common.save')) ?></button>
            </div>
        </form>
    </div>
</div>

<!-- Vehicle Photo Gallery Modal -->
<div class="modal fade" id="galleryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header justify-content-between align-items-center gap-3">
                <div style="min-width:0;">
                    <h5 class="modal-title mb-0" id="galleryModalTitle"><?= e(__('vehicles.gallery_title')) ?></h5>
                    <div style="font-size:12.5px;color:var(--muted-foreground);margin-top:2px;" id="galleryModalSub"></div>
                </div>
                <div class="d-flex align-items-center gap-3 flex-shrink-0">
                    <span class="ui-badge ui-badge-neutral tabular-nums" id="gallerySlotBadge"></span>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body">
                <!-- Empty State -->
                <div id="galleryEmptyState" class="ui-empty py-4 mb-3" style="border:1px dashed var(--border-strong);border-radius:var(--radius-md);display:none;">
                    <?= e(__('vehicles.gallery_empty')) ?>
                </div>

                <!-- Large Preview Stage -->
                <div id="galleryStageWrap" class="mb-3" style="display:none;">
                    <div class="gallery-stage">
                        <img id="galleryStageImg" src="" alt="Vehicle preview">
                        <button type="button" class="gallery-nav-btn prev" id="galleryPrevBtn" onclick="stepGallery(-1)" aria-label="Previous">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                        </button>
                        <button type="button" class="gallery-nav-btn next" id="galleryNextBtn" onclick="stepGallery(1)" aria-label="Next">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Thumbnail Management Grid -->
                <div id="galleryGrid" class="gallery-grid mb-3"></div>

                <!-- Upload More Form -->
                <div id="galleryUploadBox" class="p-3 rounded-3" style="background-color:var(--bg-muted);border:1px solid var(--border);">
                    <form method="POST" enctype="multipart/form-data" id="galleryUploadForm">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="upload_images">
                        <input type="hidden" name="vehicle_id" id="galleryUploadVehicleId" value="">

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                            <label for="galleryFileInput" class="form-label mb-0"><?= e(__('vehicles.gallery_upload_title')) ?></label>
                            <span style="font-size:11.5px;color:var(--muted-foreground);">
                                <?= e(__('vehicles.field.images_hint', ['max' => VehicleManager::MAX_IMAGES_PER_VEHICLE])) ?>
                            </span>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="file"
                                   id="galleryFileInput"
                                   name="images[]"
                                   class="form-control flex-grow-1"
                                   style="min-width:220px;width:auto;height:36px;"
                                   accept="image/jpeg,image/png,image/webp"
                                   multiple
                                   required>
                            <button type="submit" class="btn-ui btn-ui-primary">
                                <i data-lucide="upload"></i>
                                <span><?= e(__('vehicles.gallery_upload_btn')) ?></span>
                            </button>
                        </div>
                        <div id="galleryUploadPreview" class="upload-preview-strip"></div>
                    </form>
                </div>

                <div id="galleryFullNotice" class="ui-alert ui-alert-info py-2 px-3 mb-0" style="display:none;font-size:12.5px;">
                    <div class="ui-alert-content">
                        <span><?= e(__('vehicles.gallery_full', ['max' => VehicleManager::MAX_IMAGES_PER_VEHICLE])) ?></span>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-ui btn-ui-outline" data-bs-dismiss="modal"><?= e(__('common.close')) ?></button>
            </div>
        </div>
    </div>
</div>

<!-- Hidden forms for Gallery Set-Primary & Delete actions -->
<form method="POST" id="galleryActionForm" style="display:none;">
    <?= csrfField() ?>
    <input type="hidden" name="action" id="gaAction" value="">
    <input type="hidden" name="vehicle_id" id="gaVehicleId" value="">
    <input type="hidden" name="image_id" id="gaImageId" value="">
</form>

<script>
const galleryMap = <?= json_encode($galleryMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const maxVehicleImages = <?= VehicleManager::MAX_IMAGES_PER_VEHICLE ?>;
const openGalleryOnLoad = <?= $openGalleryId ?>;

const i18nGallery = {
    slots: <?= json_encode(__('vehicles.gallery_slots')) ?>,
    primary: <?= json_encode(__('vehicles.gallery_primary')) ?>,
    setPrimary: <?= json_encode(__('vehicles.gallery_set_primary')) ?>,
    deleteConfirm: <?= json_encode(__('vehicles.gallery_delete_confirm')) ?>,
    delLabel: <?= json_encode(__('common.delete')) ?>,
};

let activeGalleryVehicle = null;
let activeGalleryIdx = 0;

function renderPreviewStrip(inputEl, containerEl) {
    containerEl.innerHTML = '';
    if (!inputEl.files) return;
    Array.from(inputEl.files).slice(0, maxVehicleImages).forEach((file) => {
        if (!file.type.startsWith('image/')) return;
        const img = document.createElement('img');
        img.className = 'upload-preview-thumb';
        img.src = URL.createObjectURL(file);
        img.onload = () => URL.revokeObjectURL(img.src);
        containerEl.appendChild(img);
    });
}

document.getElementById('vImagesInput')?.addEventListener('change', function () {
    renderPreviewStrip(this, document.getElementById('vImagesPreview'));
});

document.getElementById('galleryFileInput')?.addEventListener('change', function () {
    renderPreviewStrip(this, document.getElementById('galleryUploadPreview'));
});

function openVehicleModal(data = null) {
    const modal = new bootstrap.Modal(document.getElementById('vehicleModal'));
    const statusSelect = document.getElementById('vStatus');
    document.getElementById('vImagesInput').value = '';
    document.getElementById('vImagesPreview').innerHTML = '';

    if (data) {
        document.getElementById('vehicleModalTitle').textContent = <?= json_encode(__('vehicles.modal_edit')) ?>;
        document.getElementById('vehicleSubmitBtn').textContent = <?= json_encode(__('common.update')) ?>;
        document.getElementById('vehicleAction').value = 'update';
        document.getElementById('vehicleId').value = data.id;
        document.getElementById('vCode').value = data.code;
        document.getElementById('vName').value = data.name;
        document.getElementById('vType').value = data.type;
        document.getElementById('vPlate').value = data.license_plate;
        document.getElementById('vYear').value = data.year;
        document.getElementById('vRate').value = data.daily_rate;
        document.getElementById('vCapacity').value = data.capacity;
        document.getElementById('vNotes').value = data.notes || '';

        if (data.status === 'rented') {
            statusSelect.disabled = true;
            statusSelect.value = 'available';
        } else {
            statusSelect.disabled = false;
            statusSelect.value = data.status;
        }
    } else {
        document.getElementById('vehicleModalTitle').textContent = <?= json_encode(__('vehicles.modal_add')) ?>;
        document.getElementById('vehicleSubmitBtn').textContent = <?= json_encode(__('common.save')) ?>;
        document.getElementById('vehicleAction').value = 'create';
        document.getElementById('vehicleId').value = '';
        document.getElementById('vCode').value = '';
        document.getElementById('vName').value = '';
        document.getElementById('vType').value = 'car';
        document.getElementById('vPlate').value = '';
        document.getElementById('vYear').value = <?= (int) date('Y') ?>;
        document.getElementById('vRate').value = 350000;
        document.getElementById('vCapacity').value = 5;
        document.getElementById('vNotes').value = '';
        statusSelect.disabled = false;
        statusSelect.value = 'available';
    }

    modal.show();
}

function submitGalleryAction(action, vehicleId, imageId) {
    if (action === 'delete_image' && !confirm(i18nGallery.deleteConfirm)) {
        return;
    }
    document.getElementById('gaAction').value = action;
    document.getElementById('gaVehicleId').value = vehicleId;
    document.getElementById('gaImageId').value = imageId;
    document.getElementById('galleryActionForm').submit();
}

function renderGalleryStage() {
    if (!activeGalleryVehicle) return;
    const imgs = activeGalleryVehicle.images;

    if (imgs.length === 0) {
        document.getElementById('galleryStageWrap').style.display = 'none';
        document.getElementById('galleryEmptyState').style.display = 'block';
        return;
    }

    document.getElementById('galleryEmptyState').style.display = 'none';
    document.getElementById('galleryStageWrap').style.display = 'block';
    document.getElementById('galleryStageImg').src = imgs[activeGalleryIdx].path;

    const showNav = imgs.length > 1 ? 'inline-flex' : 'none';
    document.getElementById('galleryPrevBtn').style.display = showNav;
    document.getElementById('galleryNextBtn').style.display = showNav;

    document.querySelectorAll('#galleryGrid .gallery-item-card').forEach((card, idx) => {
        card.classList.toggle('active', idx === activeGalleryIdx);
    });
}

function stepGallery(delta) {
    if (!activeGalleryVehicle || activeGalleryVehicle.images.length <= 1) return;
    const len = activeGalleryVehicle.images.length;
    activeGalleryIdx = (activeGalleryIdx + delta + len) % len;
    renderGalleryStage();
}

function openGalleryModal(vehicleId) {
    const v = galleryMap[vehicleId];
    if (!v) return;

    activeGalleryVehicle = v;
    activeGalleryIdx = 0;

    document.getElementById('galleryModalTitle').textContent = v.name;
    document.getElementById('galleryModalSub').textContent = v.code + ' · ' + v.plate + ' · ' + v.type_label;
    document.getElementById('gallerySlotBadge').textContent = i18nGallery.slots
        .replace(':used', v.images.length)
        .replace(':max', maxVehicleImages);
    document.getElementById('galleryUploadVehicleId').value = v.id;
    document.getElementById('galleryFileInput').value = '';
    document.getElementById('galleryUploadPreview').innerHTML = '';

    const isFull = v.images.length >= maxVehicleImages;
    document.getElementById('galleryUploadBox').style.display = isFull ? 'none' : 'block';
    document.getElementById('galleryFullNotice').style.display = isFull ? 'flex' : 'none';

    const grid = document.getElementById('galleryGrid');
    grid.innerHTML = '';

    v.images.forEach((img, idx) => {
        const card = document.createElement('div');
        card.className = 'gallery-item-card' + (idx === 0 ? ' active' : '');

        const thumb = document.createElement('div');
        thumb.className = 'gallery-item-thumb';
        thumb.onclick = () => {
            activeGalleryIdx = idx;
            renderGalleryStage();
        };

        const imgEl = document.createElement('img');
        imgEl.src = img.path;
        imgEl.alt = v.name;
        thumb.appendChild(imgEl);

        if (img.is_primary) {
            const badge = document.createElement('span');
            badge.className = 'gallery-item-badge';
            badge.textContent = i18nGallery.primary;
            thumb.appendChild(badge);
        }

        const actions = document.createElement('div');
        actions.className = 'gallery-item-actions';

        if (!img.is_primary) {
            const primaryBtn = document.createElement('button');
            primaryBtn.type = 'button';
            primaryBtn.className = 'btn-ui btn-ui-outline gallery-item-set-btn';
            primaryBtn.textContent = i18nGallery.setPrimary;
            primaryBtn.onclick = () => submitGalleryAction('set_primary_image', v.id, img.id);
            actions.appendChild(primaryBtn);
        } else {
            const primaryText = document.createElement('span');
            primaryText.className = 'gallery-item-primary-label';
            primaryText.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg><span>' + i18nGallery.primary + '</span>';
            actions.appendChild(primaryText);
        }

        const delBtn = document.createElement('button');
        delBtn.type = 'button';
        delBtn.className = 'btn-ui btn-ui-danger-outline gallery-item-del-btn';
        delBtn.title = i18nGallery.delLabel;
        delBtn.setAttribute('aria-label', i18nGallery.delLabel);
        delBtn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/></svg>';
        delBtn.onclick = () => submitGalleryAction('delete_image', v.id, img.id);
        actions.appendChild(delBtn);

        card.appendChild(thumb);
        card.appendChild(actions);
        grid.appendChild(card);
    });

    renderGalleryStage();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('galleryModal')).show();
}

if (openGalleryOnLoad && galleryMap[openGalleryOnLoad]) {
    window.addEventListener('DOMContentLoaded', () => openGalleryModal(openGalleryOnLoad));
}
</script>
