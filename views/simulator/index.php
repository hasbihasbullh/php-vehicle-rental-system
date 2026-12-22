<?php

$vehicleManager = new VehicleManager($db);

// Parse $_GET reliably across all PHP SAPIs (supports late = 0 properly)
$rawDays = $_GET['days'] ?? null;
$parsedDays = $rawDays !== null
    ? filter_var($rawDays, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => MAX_RENTAL_DAYS]])
    : false;
$duration = ($parsedDays !== false) ? (int) $parsedDays : 7;

$rawLate = $_GET['late'] ?? null;
$parsedLate = $rawLate !== null
    ? filter_var($rawLate, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 30]])
    : false;
$lateDays = ($parsedLate !== false) ? (int) $parsedLate : 2;

$vehicles = $vehicleManager->getAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= e(__('nav.simulator')) ?></h1>
        <p class="page-description"><?= e(__('simulator.desc')) ?></p>
    </div>
    <a href="index.php?page=rental-create" class="btn-ui btn-ui-primary">
        <i data-lucide="key-round"></i>
        <span><?= e(__('rentals.btn_new')) ?></span>
    </a>
</div>

<!-- OOP Rules Reference Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="oop-rule-box">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="ui-badge ui-badge-info"><?= e(__('vehicle.type.car')) ?></span>
                <span class="oop-code-tag">Car extends Vehicle</span>
            </div>
            <div style="font-size:13px;color:#3f3f46;"><?= e(__('vehicle.rule.car')) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="oop-rule-box">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="ui-badge ui-badge-neutral"><?= e(__('vehicle.type.motorcycle')) ?></span>
                <span class="oop-code-tag">Motorcycle extends Vehicle</span>
            </div>
            <div style="font-size:13px;color:#3f3f46;"><?= e(__('vehicle.rule.motorcycle')) ?></div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="oop-rule-box">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <span class="ui-badge ui-badge-warning"><?= e(__('vehicle.type.bus')) ?></span>
                <span class="oop-code-tag">Bus extends Vehicle</span>
            </div>
            <div style="font-size:13px;color:#3f3f46;"><?= e(__('vehicle.rule.bus')) ?></div>
        </div>
    </div>
</div>

<!-- Simulator Form -->
<div class="ui-card mb-4">
    <div class="ui-card-body py-3">
        <form action="index.php" method="GET" id="simulatorForm" class="row g-3 align-items-end">
            <input type="hidden" name="page" value="simulator">
            <div class="col-6 col-md-4">
                <label for="simDays" class="form-label"><?= e(__('simulator.duration')) ?></label>
                <input type="number" id="simDays" name="days" class="form-control"
                       min="1" max="<?= MAX_RENTAL_DAYS ?>" value="<?= $duration ?>" required>
            </div>
            <div class="col-6 col-md-4">
                <label for="simLate" class="form-label"><?= e(__('simulator.late_days')) ?></label>
                <input type="number" id="simLate" name="late" class="form-control"
                       min="0" max="30" value="<?= $lateDays ?>" required>
            </div>
            <div class="col-12 col-md-4">
                <button type="submit" class="btn-ui btn-ui-primary w-100">
                    <i data-lucide="calculator"></i>
                    <span><?= e(__('simulator.calculate')) ?></span>
                </button>
            </div>
        </form>

        <!-- Quick Presets -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3" style="border-top:1px solid var(--border);">
            <div class="d-flex flex-wrap align-items-center gap-1">
                <span style="font-size:12px;color:var(--muted-foreground);margin-right:4px;">
                    <?= e(__('simulator.quick_presets')) ?>
                </span>
                <?php foreach ([1, 3, 7, 14, 30] as $presetDays): ?>
                    <a href="index.php?page=simulator&days=<?= $presetDays ?>&late=<?= $lateDays ?>"
                       class="btn-ui btn-ui-sm <?= $duration === $presetDays ? 'btn-ui-primary' : 'btn-ui-outline' ?>"
                       data-preset-days="<?= $presetDays ?>">
                        <?= $presetDays ?> <?= e(__('common.days')) ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <span class="ui-badge ui-badge-neutral tabular-nums" id="simActiveBadge">
                <?= e(__('simulator.active_badge', ['days' => $duration, 'late' => $lateDays])) ?>
            </span>
        </div>
    </div>
</div>

<!-- Comparison Table -->
<div class="ui-card">
    <div class="ui-card-header">
        <div>
            <h2 class="ui-card-title"><?= e(__('simulator.rules_title')) ?></h2>
            <p class="ui-card-desc">
                <?= e(__('simulator.legend_green')) ?> &middot; <?= e(__('simulator.legend_red')) ?>
            </p>
        </div>
    </div>
    <div class="ui-card-body">
        <div class="ui-table-wrap">
            <table class="ui-table" id="simulatorTable">
                <thead>
                    <tr>
                        <th><?= e(__('simulator.col.vehicle')) ?></th>
                        <th class="text-end"><?= e(__('simulator.col.rate')) ?></th>
                        <th class="text-end">
                            <?= e(__('simulator.col.parent_cost')) ?>
                            <div style="font-size:11px;font-weight:400;" id="hdrParentFormula">
                                (<?= e(__('simulator.parent_formula', ['days' => $duration])) ?>)
                            </div>
                        </th>
                        <th class="text-end">
                            <?= e(__('simulator.col.override_cost')) ?>
                            <div style="font-size:11px;font-weight:400;" id="hdrOverrideFormula">
                                calculateCost(<?= $duration ?>)
                            </div>
                        </th>
                        <th class="text-end"><?= e(__('simulator.col.diff')) ?></th>
                        <th class="text-end">
                            <span id="hdrLateLabel"><?= e(__('simulator.col.late_fee', ['days' => $lateDays])) ?></span>
                            <div style="font-size:11px;font-weight:400;" id="hdrLateFormula">
                                calculateLateFee(<?= $lateDays ?>)
                            </div>
                        </th>
                        <th class="text-end"><?= e(__('simulator.col.grand_total')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($vehicles)): ?>
                        <tr>
                            <td colspan="7" class="ui-empty"><?= e(__('vehicles.empty')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($vehicles as $v): ?>
                            <?php
                            $parentCost = $v->calculateBaseCost($duration);
                            $overrideCost = $v->calculateCost($duration);
                            $diff = $overrideCost - $parentCost;
                            $lateFee = $v->calculateLateFee($lateDays);
                            $grandTotal = $overrideCost + $lateFee;
                            $sign = $diff > 0 ? '+' : ($diff < 0 ? '-' : '');
                            $diffClass = $diff > 0 ? 'text-danger fw-medium' : ($diff < 0 ? 'text-success fw-medium' : 'text-muted');
                            ?>
                            <tr data-type="<?= e($v->getType()) ?>" data-rate="<?= $v->getDailyRate() ?>">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="vehicle-icon-box">
                                            <i data-lucide="<?= e($v->getIcon()) ?>"></i>
                                        </span>
                                        <div>
                                            <div style="font-weight:500;"><?= e($v->getName()) ?></div>
                                            <div style="font-size:12px;color:var(--muted-foreground);">
                                                <span class="oop-code-tag"><?= e($v->getClassName()) ?></span>
                                                <span class="ms-1"><?= e($v->getTypeLabel()) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end tabular-nums"><?= formatRupiah($v->getDailyRate()) ?></td>
                                <td class="text-end tabular-nums text-muted sim-parent"><?= formatRupiah($parentCost) ?></td>
                                <td class="text-end tabular-nums sim-override" style="font-weight:600;"><?= formatRupiah($overrideCost) ?></td>
                                <td class="text-end tabular-nums sim-diff <?= $diffClass ?>">
                                    <?= $diff === 0 ? 'Rp 0' : $sign . formatRupiah(abs($diff)) ?>
                                </td>
                                <td class="text-end tabular-nums sim-late <?= $lateFee > 0 ? 'text-danger fw-medium' : 'text-muted' ?>">
                                    <?= formatRupiah($lateFee) ?>
                                </td>
                                <td class="text-end tabular-nums sim-total" style="font-weight:700;">
                                    <?= formatRupiah($grandTotal) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    const daysInput = document.getElementById('simDays');
    const lateInput = document.getElementById('simLate');
    const form = document.getElementById('simulatorForm');
    const maxDays = <?= MAX_RENTAL_DAYS ?>;
    const busDriverFee = <?= Bus::DRIVER_FEE ?>;

    const tplParent = <?= json_encode(__('simulator.parent_formula')) ?>;
    const tplLateHdr = <?= json_encode(__('simulator.col.late_fee')) ?>;
    const tplActiveBadge = <?= json_encode(__('simulator.active_badge')) ?>;

    function formatRp(amount) {
        return 'Rp ' + Math.round(amount).toLocaleString('id-ID');
    }

    function calcVehicle(type, rate, days, late) {
        const parentCost = rate * days;
        let overrideCost = parentCost;
        let lateFee = Math.round(rate * 0.5 * late);

        if (type === 'car') {
            if (days >= 7) {
                overrideCost = Math.round(parentCost * 0.90);
            }
        } else if (type === 'motorcycle') {
            if (days >= 3) {
                overrideCost = Math.round(parentCost * 0.85);
            }
            lateFee = rate * late;
        } else if (type === 'bus') {
            overrideCost = parentCost + (busDriverFee * days);
            lateFee = Math.round(rate * 0.5 * late) + (busDriverFee * late);
        }

        return {
            parentCost,
            overrideCost,
            diff: overrideCost - parentCost,
            lateFee,
            total: overrideCost + lateFee,
        };
    }

    function recalculateTable() {
        let days = parseInt(daysInput.value, 10);
        let late = parseInt(lateInput.value, 10);

        if (isNaN(days) || days < 1) days = 1;
        if (days > maxDays) days = maxDays;
        if (isNaN(late) || late < 0) late = 0;
        if (late > 30) late = 30;

        document.getElementById('hdrParentFormula').textContent = '(' + tplParent.replace(':days', days) + ')';
        document.getElementById('hdrOverrideFormula').textContent = 'calculateCost(' + days + ')';
        document.getElementById('hdrLateLabel').textContent = tplLateHdr.replace(':days', late);
        document.getElementById('hdrLateFormula').textContent = 'calculateLateFee(' + late + ')';
        document.getElementById('simActiveBadge').textContent = tplActiveBadge
            .replace(':days', days)
            .replace(':late', late);

        document.querySelectorAll('#simulatorTable tbody tr[data-type]').forEach((row) => {
            const type = row.dataset.type;
            const rate = parseInt(row.dataset.rate, 10) || 0;
            const res = calcVehicle(type, rate, days, late);

            row.querySelector('.sim-parent').textContent = formatRp(res.parentCost);
            row.querySelector('.sim-override').textContent = formatRp(res.overrideCost);

            const diffEl = row.querySelector('.sim-diff');
            if (res.diff < 0) {
                diffEl.textContent = '-' + formatRp(Math.abs(res.diff));
                diffEl.className = 'text-end tabular-nums sim-diff text-success fw-medium';
            } else if (res.diff > 0) {
                diffEl.textContent = '+' + formatRp(res.diff);
                diffEl.className = 'text-end tabular-nums sim-diff text-danger fw-medium';
            } else {
                diffEl.textContent = 'Rp 0';
                diffEl.className = 'text-end tabular-nums sim-diff text-muted';
            }

            const lateEl = row.querySelector('.sim-late');
            lateEl.textContent = formatRp(res.lateFee);
            lateEl.className = 'text-end tabular-nums sim-late ' + (res.lateFee > 0 ? 'text-danger fw-medium' : 'text-muted');

            row.querySelector('.sim-total').textContent = formatRp(res.total);
        });

        document.querySelectorAll('[data-preset-days]').forEach((btn) => {
            const preset = parseInt(btn.dataset.presetDays, 10);
            btn.classList.toggle('btn-ui-primary', preset === days);
            btn.classList.toggle('btn-ui-outline', preset !== days);
            btn.href = 'index.php?page=simulator&days=' + preset + '&late=' + late;
        });
    }

    daysInput?.addEventListener('input', recalculateTable);
    lateInput?.addEventListener('input', recalculateTable);

    form?.addEventListener('submit', function () {
        // Clamp inputs cleanly before GET submission so server-side PHP OOP matches
        let days = parseInt(daysInput.value, 10);
        let late = parseInt(lateInput.value, 10);
        if (isNaN(days) || days < 1) daysInput.value = 1;
        if (days > maxDays) daysInput.value = maxDays;
        if (isNaN(late) || late < 0) lateInput.value = 0;
        if (late > 30) lateInput.value = 30;
        recalculateTable();
    });
})();
</script>
