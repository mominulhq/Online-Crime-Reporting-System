<?php
/**
 * One chart panel with a title, a subtitle and a "Table" toggle that shows the
 * same numbers as an accessible data table.
 * @var array $chart id, title, sub, height (px), type ('canvas' | 'heatmap')
 */
$type = $chart['type'] ?? 'canvas';
?>
<figure class="chart-card" data-chart-card="<?= e($chart['id']) ?>">
    <figcaption class="chart-head">
        <div>
            <h2 class="chart-title"><?= e($chart['title']) ?></h2>
            <?php if (!empty($chart['sub'])): ?><p class="chart-sub"><?= e($chart['sub']) ?></p><?php endif; ?>
        </div>
        <button type="button" class="btn btn-sm btn-light chart-table-toggle" data-table-toggle="<?= e($chart['id']) ?>" aria-pressed="false">
            <i class="bi bi-table"></i> Table
        </button>
    </figcaption>
    <div class="chart-body">
        <?php if ($type === 'heatmap'): ?>
            <div class="heatmap" id="<?= e($chart['id']) ?>" role="img" aria-label="<?= e($chart['title']) ?>"></div>
        <?php else: ?>
            <div class="chart-canvas" style="height: <?= (int) ($chart['height'] ?? 280) ?>px">
                <canvas id="<?= e($chart['id']) ?>" role="img" aria-label="<?= e($chart['title']) ?>"></canvas>
            </div>
        <?php endif; ?>
        <div class="chart-table" id="<?= e($chart['id']) ?>-table" hidden></div>
    </div>
</figure>
