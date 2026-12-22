<?php

$vehicleManager = new VehicleManager($db);
$customerModel = new Customer($db);
$rentalModel = new Rental($db);

// Handle Rental Creation POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrf('index.php?page=rental-create');

    $vehicleId = (int) input('vehicle_id');
    $customerId = (int) input('customer_id');
    $rentalDate = input('rental_date');
    $durationDays = (int) input('duration_days');
    $notes = input('notes');

    $dt = DateTime::createFromFormat('Y-m-d', $rentalDate);
    if (
        $vehicleId <= 0 ||
        $customerId <= 0 ||
        !$dt ||
        $dt->format('Y-m-d') !== $rentalDate ||
        $durationDays < 1 ||
        $durationDays > MAX_RENTAL_DAYS
    ) {
        setFlash('error', __('msg.validation_failed'));
        redirect('index.php?page=rental-create&vehicle_id=' . $vehicleId);
    }

    try {
        $res = $rentalModel->createRental($vehicleId, $customerId, $rentalDate, $durationDays, $notes);
        setFlash('success', __('msg.rental_created', ['code' => $res['rental_code']]));
        redirect('index.php?page=receipt&id=' . $res['id']);
    } catch (RuntimeException $e) {
        setFlash('error', $e->getMessage());
        redirect('index.php?page=rental-create&vehicle_id=' . $vehicleId);
    } catch (PDOException $e) {
        setFlash('error', __('msg.db_error'));
        redirect('index.php?page=rental-create');
    }
}

$availableVehicles = $vehicleManager->getAvailable();
$activeCustomers = $customerModel->getActive();
$preselectedVehicleId = (int) ($_GET['vehicle_id'] ?? 0);

// Prepare vehicle metadata & gallery map for live OOP preview panel
$vehicleMap = [];
foreach ($availableVehicles as $v) {
    $samples = [];
    foreach ([1, 3, 7, 14] as $d) {
        $samples[] = [
            'days' => $d,
            'cost' => $v->calculateCost($d),
            'base' => $v->calculateBaseCost($d),
            'diff' => $v->calculateAdjustment($d),
        ];
    }

    $vehicleMap[$v->getId()] = [
        'id' => $v->getId(),
        'code' => $v->getCode(),
        'name' => $v->getName(),
        'type' => $v->getType(),
        'type_label' => $v->getTypeLabel(),
        'class_name' => $v->getClassName(),
        'icon' => $v->getIcon(),
        'daily_rate' => $v->getDailyRate(),
        'description' => $v->getDescription(),
        'terms' => $v->getTerms(),
        'rule' => $v->getRuleSummary(),
        'late_fee_1d' => $v->calculateLateFee(1),
        'samples' => $samples,
        'images' => array_map(fn($img) => (string) $img['image_path'], $v->getImages()),
    ];
}

$today = date('Y-m-d');
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= e(__('nav.rental_create')) ?></h1>
        <p class="page-description"><?= e(__('rental_create.desc')) ?></p>
    </div>
    <a href="index.php?page=rentals" class="btn-ui btn-ui-outline">
        <i data-lucide="arrow-left"></i>
        <span><?= e(__('common.back')) ?></span>
    </a>
</div>

<?php if (empty($availableVehicles)): ?>
    <div class="ui-alert ui-alert-warning">
        <div class="ui-alert-content">
            <i data-lucide="alert-triangle" style="width:16px;height:16px;"></i>
            <span><?= e(__('rental_create.no_vehicles')) ?></span>
        </div>
        <a href="index.php?page=vehicles" class="btn-ui btn-ui-outline btn-ui-sm"><?= e(__('nav.vehicles')) ?></a>
    </div>
<?php elseif (empty($activeCustomers)): ?>
    <div class="ui-alert ui-alert-warning">
        <div class="ui-alert-content">
            <i data-lucide="alert-triangle" style="width:16px;height:16px;"></i>
            <span><?= e(__('rental_create.no_customers')) ?></span>
        </div>
        <a href="index.php?page=customers" class="btn-ui btn-ui-outline btn-ui-sm"><?= e(__('nav.customers')) ?></a>
    </div>
<?php else: ?>
<div class="row g-4">
    <!-- Left: Booking Form -->
    <div class="col-12 col-lg-7">
        <div class="ui-card">
            <div class="ui-card-header">
                <h2 class="ui-card-title"><?= e(__('rental_create.form_title')) ?></h2>
            </div>
            <div class="ui-card-body">
                <form method="POST" id="rentalCreateForm">
                    <?= csrfField() ?>

                    <div class="mb-3">
                        <label for="vehicleSelect" class="form-label"><?= e(__('rental_create.select_vehicle')) ?> *</label>
                        <select name="vehicle_id" id="vehicleSelect" class="form-select" required>
                            <option value=""><?= e(__('rental_create.select_vehicle_ph')) ?></option>
                            <?php foreach ($availableVehicles as $v): ?>
                                <option value="<?= $v->getId() ?>" <?= $preselectedVehicleId === $v->getId() ? 'selected' : '' ?>>
                                    [<?= e($v->getTypeLabel()) ?>] <?= e($v->getName()) ?> (<?= e($v->getLicensePlate()) ?>) — <?= formatRupiah($v->getDailyRate()) ?>/<?= e(__('common.day')) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="customerSelect" class="form-label"><?= e(__('rental_create.select_customer')) ?> *</label>
                        <select name="customer_id" id="customerSelect" class="form-select" required>
                            <option value=""><?= e(__('rental_create.select_customer_ph')) ?></option>
                            <?php foreach ($activeCustomers as $c): ?>
                                <option value="<?= (int) $c['id'] ?>">
                                    <?= e($c['name']) ?> (<?= e($c['customer_code']) ?> · <?= e($c['phone']) ?> · <?= e(tLicense($c['driver_license'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="rentalDateInput" class="form-label"><?= e(__('rental_create.rental_date')) ?> *</label>
                            <input type="date" name="rental_date" id="rentalDateInput" class="form-control"
                                   value="<?= $today ?>" min="<?= $today ?>" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="durationInput" class="form-label"><?= e(__('rental_create.duration')) ?> *</label>
                            <input type="number" name="duration_days" id="durationInput" class="form-control"
                                   min="1" max="<?= MAX_RENTAL_DAYS ?>" value="3" required>
                            <div style="font-size:12px;color:var(--muted-foreground);margin-top:4px;">
                                <?= e(__('rental_create.duration_hint', ['max' => MAX_RENTAL_DAYS])) ?>
                            </div>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label for="notesInput" class="form-label">
                            <?= e(__('common.notes')) ?> <span class="text-muted fw-normal">(<?= e(__('common.optional')) ?>)</span>
                        </label>
                        <textarea name="notes" id="notesInput" class="form-control" rows="2"
                                  placeholder="<?= e(__('rental_create.notes_placeholder')) ?>"></textarea>
                    </div>

                    <!-- Live Cost Summary Box -->
                    <div class="p-3 rounded-3 mb-4" style="background-color:var(--bg-muted);border:1px solid var(--border);">
                        <div style="font-size:12.5px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--muted-foreground);margin-bottom:10px;">
                            <?= e(__('rental_create.preview_title')) ?>
                        </div>
                        <div class="d-flex justify-content-between mb-1" style="font-size:13.5px;">
                            <span class="text-muted"><?= e(__('rental_create.due_date')) ?></span>
                            <span class="tabular-nums fw-medium" id="liveDueDate">-</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1" style="font-size:13.5px;">
                            <span class="text-muted"><?= e(__('rental_create.base_cost')) ?></span>
                            <span class="tabular-nums" id="liveBaseCost">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2" style="font-size:13.5px;">
                            <span class="text-muted"><?= e(__('rental_create.adjustment')) ?></span>
                            <span class="tabular-nums fw-medium" id="liveAdjustment">Rp 0</span>
                        </div>
                        <div class="d-flex justify-content-between pt-2" style="border-top:1px solid var(--border);font-size:16px;font-weight:700;">
                            <span><?= e(__('rental_create.estimated_total')) ?></span>
                            <span class="tabular-nums" id="liveTotalCost">Rp 0</span>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn-ui btn-ui-primary">
                            <i data-lucide="check"></i>
                            <span><?= e(__('rental_create.submit')) ?></span>
                        </button>
                        <a href="index.php?page=rentals" class="btn-ui btn-ui-outline">
                            <?= e(__('common.cancel')) ?>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Right: Dynamic OOP Vehicle Info & Gallery Preview Card -->
    <div class="col-12 col-lg-5">
        <div class="ui-card">
            <div class="ui-card-header">
                <h2 class="ui-card-title"><?= e(__('rental_create.vehicle_info')) ?></h2>
            </div>
            <div class="ui-card-body">
                <div id="vehicleInfoEmpty" class="ui-empty py-4">
                    <?= e(__('rental_create.select_prompt')) ?>
                </div>

                <div id="vehicleInfoContent" style="display:none;">
                    <!-- Multi-Image Carousel Preview -->
                    <div id="rentalPhotoWrap" class="mb-3" style="display:none;">
                        <div class="gallery-stage">
                            <img id="rentalStageImg" src="" alt="Vehicle photo">
                            <button type="button" class="gallery-nav-btn prev" id="rentalPrevBtn" onclick="stepRentalPhoto(-1)" aria-label="Previous">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                            </button>
                            <button type="button" class="gallery-nav-btn next" id="rentalNextBtn" onclick="stepRentalPhoto(1)" aria-label="Next">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                            </button>
                        </div>
                        <div id="rentalPhotoThumbs" class="rental-gallery-thumbs"></div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <div>
                            <div style="font-size:16px;font-weight:600;" id="infoName"></div>
                            <div style="font-size:12.5px;color:var(--muted-foreground);" id="infoRule"></div>
                        </div>
                        <span class="oop-code-tag" id="infoClass"></span>
                    </div>

                    <p style="font-size:13.5px;color:#3f3f46;" id="infoDesc"></p>

                    <div class="mb-3">
                        <div style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--muted-foreground);margin-bottom:4px;">
                            <?= e(__('rental_create.terms')) ?>
                        </div>
                        <p style="font-size:13px;margin:0;" id="infoTerms"></p>
                    </div>

                    <div class="mb-3">
                        <div style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.04em;color:var(--muted-foreground);margin-bottom:8px;">
                            <?= e(__('rental_create.sample_rates')) ?>
                        </div>
                        <div class="ui-table-wrap">
                            <table class="ui-table">
                                <thead>
                                    <tr>
                                        <th><?= e(__('rental_create.duration')) ?></th>
                                        <th class="text-end"><?= e(__('rentals.col.rental_cost')) ?></th>
                                    </tr>
                                </thead>
                                <tbody id="infoSampleRows"></tbody>
                            </table>
                        </div>
                    </div>

                    <div class="ui-alert ui-alert-info py-2 px-3 mb-0" style="font-size:12.5px;">
                        <div class="ui-alert-content">
                            <i data-lucide="info" style="width:14px;height:14px;flex-shrink:0;"></i>
                            <span id="infoLateFee"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const vehicleMap = <?= json_encode($vehicleMap, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const daysWord = <?= json_encode(__('common.days')) ?>;
const lateFeeTpl = <?= json_encode(__('rental_create.late_fee_info')) ?>;

let rentalPhotos = [];
let rentalPhotoIdx = 0;

function formatRp(amount) {
    return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
}

function calcOopCost(v, days) {
    const base = v.daily_rate * days;
    let total = base;

    if (v.type === 'car' && days >= 7) {
        total = Math.round(base * 0.90);
    } else if (v.type === 'motorcycle' && days >= 3) {
        total = Math.round(base * 0.85);
    } else if (v.type === 'bus') {
        total = base + (350000 * days);
    }

    return { base, total, adjustment: total - base };
}

function renderRentalPhotoStage() {
    const wrap = document.getElementById('rentalPhotoWrap');
    if (!rentalPhotos || rentalPhotos.length === 0) {
        wrap.style.display = 'none';
        return;
    }

    wrap.style.display = 'block';
    document.getElementById('rentalStageImg').src = rentalPhotos[rentalPhotoIdx];

    const showNav = rentalPhotos.length > 1 ? 'inline-flex' : 'none';
    document.getElementById('rentalPrevBtn').style.display = showNav;
    document.getElementById('rentalNextBtn').style.display = showNav;

    document.querySelectorAll('#rentalPhotoThumbs .rental-gallery-thumb').forEach((btn, idx) => {
        btn.classList.toggle('active', idx === rentalPhotoIdx);
    });
}

function stepRentalPhoto(delta) {
    if (rentalPhotos.length <= 1) return;
    rentalPhotoIdx = (rentalPhotoIdx + delta + rentalPhotos.length) % rentalPhotos.length;
    renderRentalPhotoStage();
}

function populateRentalPhotos(images, vehicleName) {
    rentalPhotos = images || [];
    rentalPhotoIdx = 0;

    const thumbWrap = document.getElementById('rentalPhotoThumbs');
    thumbWrap.innerHTML = '';

    if (rentalPhotos.length > 1) {
        rentalPhotos.forEach((src, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'rental-gallery-thumb' + (idx === 0 ? ' active' : '');
            btn.onclick = () => {
                rentalPhotoIdx = idx;
                renderRentalPhotoStage();
            };
            const img = document.createElement('img');
            img.src = src;
            img.alt = vehicleName;
            btn.appendChild(img);
            thumbWrap.appendChild(btn);
        });
    }

    renderRentalPhotoStage();
}

function refreshRentalPreview() {
    const vid = document.getElementById('vehicleSelect').value;
    const startVal = document.getElementById('rentalDateInput').value;
    const days = Math.max(1, Math.min(<?= MAX_RENTAL_DAYS ?>, parseInt(document.getElementById('durationInput').value || '1', 10)));

    if (startVal) {
        const dt = new Date(startVal + 'T00:00:00');
        dt.setDate(dt.getDate() + days);
        document.getElementById('liveDueDate').textContent = dt.toISOString().slice(0, 10);
    }

    const v = vehicleMap[vid];
    if (!v) {
        document.getElementById('vehicleInfoEmpty').style.display = 'block';
        document.getElementById('vehicleInfoContent').style.display = 'none';
        document.getElementById('liveBaseCost').textContent = 'Rp 0';
        document.getElementById('liveAdjustment').textContent = 'Rp 0';
        document.getElementById('liveTotalCost').textContent = 'Rp 0';
        return;
    }

    const calc = calcOopCost(v, days);
    document.getElementById('liveBaseCost').textContent = formatRp(calc.base);

    const adjEl = document.getElementById('liveAdjustment');
    if (calc.adjustment < 0) {
        adjEl.textContent = '-' + formatRp(Math.abs(calc.adjustment));
        adjEl.className = 'tabular-nums fw-medium text-success';
    } else if (calc.adjustment > 0) {
        adjEl.textContent = '+' + formatRp(calc.adjustment);
        adjEl.className = 'tabular-nums fw-medium text-danger';
    } else {
        adjEl.textContent = 'Rp 0';
        adjEl.className = 'tabular-nums text-muted';
    }

    document.getElementById('liveTotalCost').textContent = formatRp(calc.total);

    // Populate OOP Details & Multi-Image Gallery Card
    document.getElementById('vehicleInfoEmpty').style.display = 'none';
    document.getElementById('vehicleInfoContent').style.display = 'block';
    populateRentalPhotos(v.images, v.name);
    document.getElementById('infoName').textContent = v.name;
    document.getElementById('infoRule').textContent = v.rule;
    document.getElementById('infoClass').textContent = v.class_name + ' extends Vehicle';
    document.getElementById('infoDesc').textContent = v.description;
    document.getElementById('infoTerms').textContent = v.terms + '.';
    document.getElementById('infoLateFee').textContent = lateFeeTpl.replace(':fee', formatRp(v.late_fee_1d));

    const tbody = document.getElementById('infoSampleRows');
    tbody.innerHTML = '';
    v.samples.forEach((s) => {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td class="tabular-nums">${s.days} ${daysWord}</td><td class="text-end tabular-nums fw-medium">${formatRp(s.cost)}</td>`;
        tbody.appendChild(tr);
    });
}

document.getElementById('vehicleSelect')?.addEventListener('change', refreshRentalPreview);
document.getElementById('rentalDateInput')?.addEventListener('change', refreshRentalPreview);
document.getElementById('durationInput')?.addEventListener('input', refreshRentalPreview);
refreshRentalPreview();
</script>
<?php endif; ?>
