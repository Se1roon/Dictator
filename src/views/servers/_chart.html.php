<?php
/**
 * Response-time line chart. Variables: $chart (ResponseChart::build()).
 * The SVG stretches to the box (preserveAspectRatio="none"); labels and the hover tooltip are HTML.
 */
?>
<?php if (!$chart['hasData']): ?>
    <p class="chart-empty">No successful checks in this period yet.</p>
<?php else: ?>
    <div class="chart" data-chart>
        <div class="chart__y" aria-hidden="true">
            <?php foreach ($chart['yTicks'] as $tick): ?>
                <span class="chart__y-label" style="top: <?= $tick['top'] ?>%"><?= e($tick['label']) ?></span>
            <?php endforeach; ?>
        </div>

        <div class="chart__plot" data-chart-plot>
            <svg class="chart__svg" viewBox="0 0 <?= ResponseChart::WIDTH ?> <?= ResponseChart::HEIGHT ?>" preserveAspectRatio="none" aria-hidden="true">
                <?php foreach ($chart['yTicks'] as $tick): ?>
                    <?php $y = round($tick['top'] / 100 * ResponseChart::HEIGHT, 2); ?>
                    <line class="chart__grid" x1="0" x2="<?= ResponseChart::WIDTH ?>" y1="<?= $y ?>" y2="<?= $y ?>" vector-effect="non-scaling-stroke"></line>
                <?php endforeach; ?>
                <path class="chart__area" d="<?= e($chart['areaPath']) ?>"></path>
                <path class="chart__line" d="<?= e($chart['linePath']) ?>" vector-effect="non-scaling-stroke"></path>
            </svg>

            <div class="chart__cursor" data-chart-cursor hidden></div>
            <div class="chart__dot" data-chart-dot hidden></div>
            <div class="chart__tooltip" data-chart-tooltip hidden>
                <span class="chart__tooltip-time" data-chart-tooltip-time></span>
                <span class="chart__tooltip-value" data-chart-tooltip-value></span>
            </div>
        </div>

        <div class="chart__x" aria-hidden="true">
            <?php foreach ($chart['xTicks'] as $tick): ?>
                <span class="chart__x-label" style="left: <?= $tick['left'] ?>%"><?= e($tick['label']) ?></span>
            <?php endforeach; ?>
        </div>

        <script type="application/json" data-chart-points><?= json_encode($chart['points'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
    </div>
<?php endif; ?>
