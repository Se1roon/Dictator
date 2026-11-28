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
?>
<form id="check-filters" action="<?= $base ?>/checks" method="get" data-autosubmit></form>

<div class="section-header">
    <div>
        <h2 class="section-title">Check history</h2>
        <p class="section-header__note">Every check for <?= e($server->name) ?>, newest first.</p>
    </div>
    <div class="section-header__actions">
        <label class="visually-hidden" for="check-date">Day (UTC)</label>
        <input class="form__input date-input" type="date" id="check-date" name="date" form="check-filters"
               value="<?= e($dayParam) ?>" min="<?= e($minDay) ?>" max="<?= e($maxDay) ?>">

        <label class="visually-hidden" for="check-result">Result</label>
        <div class="form__select-wrap select-compact">
            <select class="form__input" id="check-result" name="result" form="check-filters">
                <option value="all" <?= $result === 'all' ? 'selected' : '' ?>>All results</option>
                <option value="up" <?= $result === 'up' ? 'selected' : '' ?>>Up only</option>
                <option value="down" <?= $result === 'down' ? 'selected' : '' ?>>Down only</option>
            </select>
            <span class="icon icon--chevron-down" aria-hidden="true"></span>
        </div>
        <button class="button button--secondary" type="submit" form="check-filters" data-autosubmit-button>Show</button>
    </div>
</div>

<section class="card" aria-labelledby="checks-count">
    <header class="card__header checks-header">
        <h3 class="card__title" id="checks-count"><?= number_format($counts['total']) ?> <?= $counts['total'] === 1 ? 'check' : 'checks' ?></h3>
        <span class="card__note">
            <?= number_format($counts['up']) ?> up · <?= number_format($counts['total'] - $counts['up']) ?> down
            · <?= e($isToday ? 'today' : $day->format('M j, Y')) ?>
        </span>
        <span class="card__note card__note--end"><?= e($server->intervalAdjective()) ?> interval</span>
    </header>

    <?php if ($checks === []): ?>
        <p class="table-empty">
            <?= $counts['total'] === 0 ? 'No checks on this day.' : 'No ' . ($result === 'up' ? 'successful' : 'failed') . ' checks on this day.' ?>
        </p>
    <?php else: ?>
        <table class="check-table">
            <thead>
                <tr>
                    <th scope="col">Timestamp (UTC) ↓</th>
                    <th scope="col">Result</th>
                    <th scope="col"><?= $server->isHttp() ? 'HTTP status' : 'Details' ?></th>
                    <th scope="col" class="check-table__number">Response time</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($checks as $index => $check): ?>
                    <tr>
                        <td class="check-table__time">
                            <span class="check-table__date"><?= e($check->checkedAt->setTimezone(new DateTimeZone('UTC'))->format('M j, Y · ')) ?></span><?= e($check->checkedAt->setTimezone(new DateTimeZone('UTC'))->format('H:i:s')) ?>
                            <?php if ($index === 0 && $page === 1 && $isToday && $result === 'all'): ?>
                                <span class="check-table__latest">Latest</span>
                            <?php endif; ?>
                        </td>
                        <td class="check-table__result">
                            <span class="badge badge--<?= $check->isUp ? 'up' : 'down' ?>"><?= $check->isUp ? 'Up' : 'Down' ?></span>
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
            <?= $matching === 0 ? 'No checks to show' : 'Showing ' . number_format($first) . '–' . number_format($last) . ' of ' . number_format($matching) . ' ' . ($matching === 1 ? 'check' : 'checks') ?>
        </span>
        <?= View::render('_pagination', ['page' => $page, 'pageCount' => $pageCount, 'url' => $pageUrl]) ?>
    </footer>
</section>
