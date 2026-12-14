<?php
/**
 * Page links: "← Previous 1 2 3 … 64 Next →".
 * Variables: $page (current, from 1), $pageCount, $url (callable(int $page): string).
 */
if ($pageCount <= 1)
    return;

## ? First, last, and the pages around the current one; gaps become "…"
$shown = array_unique(array_filter(
    [1, 2, $page - 1, $page, $page + 1, $pageCount - 1, $pageCount],
    static fn (int $p): bool => $p >= 1 && $p <= $pageCount,
));
sort($shown);
?>
<nav class="pagination" aria-label="<?= e(t('pagination.label')) ?>">
    <?php if ($page > 1): ?>
        <a class="pagination__step" href="<?= e($url($page - 1)) ?>" rel="prev">
            <span class="icon icon--arrow-left" aria-hidden="true"></span> <?= e(t('pagination.previous')) ?>
        </a>
    <?php else: ?>
        <span class="pagination__step pagination__step--disabled" aria-hidden="true">
            <span class="icon icon--arrow-left"></span> <?= e(t('pagination.previous')) ?>
        </span>
    <?php endif; ?>

    <ol class="pagination__pages">
        <?php $previous = 0; ?>
        <?php foreach ($shown as $number): ?>
            <?php if ($number > $previous + 1): ?>
                <li class="pagination__gap" aria-hidden="true">…</li>
            <?php endif; ?>
            <li>
                <a class="pagination__page" href="<?= e($url($number)) ?>"
                   <?= $number === $page ? 'aria-current="page"' : '' ?> aria-label="<?= e(t('pagination.page', ['n' => $number])) ?>"><?= $number ?></a>
            </li>
            <?php $previous = $number; ?>
        <?php endforeach; ?>
    </ol>

    <?php if ($page < $pageCount): ?>
        <a class="pagination__step" href="<?= e($url($page + 1)) ?>" rel="next">
            <?= e(t('pagination.next')) ?> <span class="icon icon--arrow-right" aria-hidden="true"></span>
        </a>
    <?php else: ?>
        <span class="pagination__step pagination__step--disabled" aria-hidden="true">
            <?= e(t('pagination.next')) ?> <span class="icon icon--arrow-right"></span>
        </span>
    <?php endif; ?>
</nav>
