<?php
/**
 * Red banner for an ongoing incident (overview and server page).
 * Variables: $incident (Incident), $downEmail (?Notification, optional),
 *            $title (optional; default "<server> is down").
 */
$title ??= $incident->serverName . ' is down';
$downEmail ??= null;

$emailText = match ($downEmail?->status) {
    'sent' => 'Email alert delivered to ' . $downEmail->recipient,
    'pending' => 'Email alert being sent to ' . $downEmail->recipient,
    'failed' => 'Email alert to ' . $downEmail->recipient . ' failed',
    default => null,
};
?>
<section class="incident-banner" aria-labelledby="incident-banner-<?= $incident->id ?>">
    <span class="icon icon--alert-circle incident-banner__icon" aria-hidden="true"></span>
    <div class="incident-banner__body">
        <p class="incident-banner__title" id="incident-banner-<?= $incident->id ?>"><?= e($title) ?></p>
        <p class="incident-banner__text">
            <?= e($incident->title()) ?> · Since <?= e(formatUtcTime($incident->startedAt)) ?>
            · <?= e(formatDuration($incident->durationSeconds())) ?> so far
            <?php if ($emailText !== null): ?>
                · <?= e($emailText) ?>
            <?php endif; ?>
        </p>
    </div>
    <a class="incident-banner__link" href="/incidents#incident-<?= $incident->id ?>">
        View incident
        <span class="icon icon--arrow-right" aria-hidden="true"></span>
    </a>
</section>
