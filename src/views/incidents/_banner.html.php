<?php
/**
 * Red banner for an ongoing incident (overview and server page).
 * Variables: $incident (Incident), $downEmail (?Notification, optional),
 *            $title (optional; default "<server> is down").
 */
$title ??= t('incidents.banner.is_down', ['name' => $incident->serverName]);
$downEmail ??= null;

$emailText = match ($downEmail?->status) {
    'sent' => t('incidents.banner.email_sent', ['email' => $downEmail->recipient]),
    'pending' => t('incidents.banner.email_sending', ['email' => $downEmail->recipient]),
    'failed' => t('incidents.banner.email_failed', ['email' => $downEmail->recipient]),
    default => null,
};
?>
<section class="incident-banner" aria-labelledby="incident-banner-<?= $incident->id ?>">
    <span class="icon icon--alert-circle incident-banner__icon" aria-hidden="true"></span>
    <div class="incident-banner__body">
        <p class="incident-banner__title" id="incident-banner-<?= $incident->id ?>"><?= e($title) ?></p>
        <p class="incident-banner__text">
            <?= e($incident->title()) ?> · <?= e(t('incidents.banner.since', ['time' => formatUtcTime($incident->startedAt)])) ?>
            · <?= e(t('incidents.banner.so_far', ['duration' => formatDuration($incident->durationSeconds())])) ?>
            <?php if ($emailText !== null): ?>
                · <?= e($emailText) ?>
            <?php endif; ?>
        </p>
    </div>
    <a class="incident-banner__link" href="/incidents#incident-<?= $incident->id ?>">
        <?= e(t('incidents.banner.view')) ?>
        <span class="icon icon--arrow-right" aria-hidden="true"></span>
    </a>
</section>
