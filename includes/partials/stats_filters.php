<?php
/**
 * Filter row shared by the statistics page and the dashboard overview.
 * @var int $months
 * @var string|null $division
 */
?>
<form class="filter-bar" id="statsFilters" aria-label="Filter statistics">
    <div class="filter-item">
        <label for="f-months"><i class="bi bi-calendar-range"></i> Period</label>
        <select class="form-select form-select-sm" id="f-months" name="months">
            <?php foreach ([3 => 'Last 3 months', 6 => 'Last 6 months', 12 => 'Last 12 months', 24 => 'Last 24 months'] as $m => $label): ?>
                <option value="<?= $m ?>"<?= selected($bundle['months'] === $m) ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filter-item">
        <label for="f-division"><i class="bi bi-geo-alt"></i> Division</label>
        <select class="form-select form-select-sm" id="f-division" name="division">
            <option value="">All divisions</option>
            <?php foreach (DIVISIONS as $d): ?>
                <option<?= selected($division === $d) ?>><?= e($d) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <span class="filter-status small text-secondary ms-auto" aria-live="polite"></span>
</form>
