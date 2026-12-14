<?php
/**
 * Server page, Check history tab.
 * Variables: $server, $day (DateTimeImmutable, UTC midnight), $minDay, $maxDay (Y-m-d), $result ('all' | 'up' | 'down'),
 *            $counts (['total' => int, 'up' => int] for the day), $checks (list<Check>, this page),
 *            $page, $pageCount, $perPage, $matching (checks matching the result filter).
 */
$base = '/servers/' . $server->id;
$dayParam = $day->format('Y-m-d');
$isToday = $dayParam === gmdate('Y-m-d');
$pageUrl = static fn (int $number): string => $base . '/checks?' . http_build_query(array_filter([
    'date' => $isToday ? null : $dayParam,
    'result' => $result === 'all' ? null : $result,
    'page' => $number > 1 ? $number : null,
]));
$first = $matching === 0 ? 0 : ($page - 1) * $perPage + 1;
$last = min($page * $perPage, $matching);
$number = static fn (int $n): string => Translator::current()->number($n);
$utcZone = new DateTimeZone('UTC');
?>
<form id="check-filters" action="<?= $base ?>/checks" method="get" data-autosubmit></form>

<div class="section-header">
    <div>
        <h2 class="section-title"><?= e(t('servers.tabs.checks')) ?></h2>
        <p class="section-header__note"><?= e(t('servers.checks.subtitle', ['name' => $server->name])) ?></p>
    </div>
    <div class="section-header__actions">
        <label class="visually-hidden" for="check-date"><?= e(t('servers.checks.day')) ?></label>
        <input class="form__input date-input" type="date" id="check-date" name="date" form="check-filters"
               value="<?= e($dayParam) ?>" min="<?= e($minDay) ?>" max="<?= e($maxDay) ?>">

        <label class="visually-hidden" for="check-result"><?= e(t('servers.checks.result')) ?></label>
        <div class="form__select-wrap select-compact">
            <select class="form__input" id="check-result" name="result" form="check-filters">
                <option value="all" <?= $result === 'all' ? 'selected' : '' ?>><?= e(t('servers.checks.all_results')) ?></option>
                <option value="up" <?= $result === 'up' ? 'selected' : '' ?>><?= e(t('servers.checks.up_only')) ?></option>
                <option value="down" <?= $result === 'down' ? 'selected' : '' ?>><?= e(t('servers.checks.down_only')) ?></option>
            </select>
            <span class="icon icon--chevron-down" aria-hidden="true"></span>
        </div>
        <button class="button button--secondary" type="submit" form="check-filters" data-autosubmit-button><?= e(t('servers.checks.show')) ?></button>
    </div>
</div>

<section class="card" aria-labelledby="checks-count">
    <header class="card__header checks-header">
        <h3 class="card__title" id="checks-count"><?= e(tn('servers.checks.count', $counts['total'], ['count' => $number($counts['total'])])) ?></h3>
        <span class="card__note">
            <?= e(t('servers.checks.up_down', ['up' => $number($counts['up']), 'down' => $number($counts['total'] - $counts['up'])])) ?>
            · <?= e($isToday ? t('servers.checks.today') : formatDate($day)) ?>
        </span>
        <span class="card__note card__note--end"><?= e($server->intervalNote()) ?></span>
    </header>

    <?php if ($checks === []): ?>
        <p class="table-empty">
            <?= e(match (true) {
                $counts['total'] === 0 => t('servers.checks.none_on_day'),
                $result === 'up' => t('servers.checks.none_successful'),
                default => t('servers.checks.none_failed'),
            }) ?>
        </p>
    <?php else: ?>
        <table class="check-table">
            <thead>
                <tr>
                    <th scope="col"><?= e(t('servers.checks.col_time')) ?> ↓</th>
                    <th scope="col"><?= e(t('servers.checks.result')) ?></th>
                    <th scope="col"><?= e(t($server->isHttp() ? 'servers.checks.col_http_status' : 'servers.checks.col_details')) ?></th>
                    <th scope="col" class="check-table__number"><?= e(t('servers.overview.response_time')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($checks as $index => $check): ?>
                    <?php $checkedAt = $check->checkedAt->setTimezone($utcZone); ?>
                    <tr>
                        <td class="check-table__time">
                            <span class="check-table__date"><?= e(formatDate($checkedAt)) ?> · </span><?= e($checkedAt->format('H:i:s')) ?>
                            <?php if ($index === 0 && $page === 1 && $isToday && $result === 'all'): ?>
                                <span class="check-table__latest"><?= e(t('servers.checks.latest')) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="check-table__result">
                            <span class="badge badge--<?= $check->isUp ? 'up' : 'down' ?>"><?= e(t($check->isUp ? 'servers.status.up' : 'servers.status.down')) ?></span>
                        </td>
                        <td class="check-table__status">
                            <?php if ($check->statusCode !== null): ?>
                                <?= $check->statusCode ?>
                                <span class="check-table__reason"><?= e($check->isUp ? 'OK' : (httpStatusText($check->statusCode) ?? '')) ?></span>
                            <?php else: ?>
                                <span class="<?= $check->isUp ? '' : 'text-down' ?>"><?= e(checkOutcome($check->error, null)) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="check-table__number"><?= $check->responseMs !== null ? $check->responseMs . ' ms' : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <footer class="card__footer card__footer--split checks-footer">
        <span>
            <?= e($matching === 0
                ? t('servers.checks.nothing_to_show')
                : tn('servers.checks.showing', $matching, ['first' => $number($first), 'last' => $number($last), 'count' => $number($matching)])) ?>
        </span>
        <?= View::render('_pagination', ['page' => $page, 'pageCount' => $pageCount, 'url' => $pageUrl]) ?>
    </footer>
</section>
