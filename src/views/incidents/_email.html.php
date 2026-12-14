<?php
/**
 * Email delivery of one incident.
 * Variables: $down (?Notification), $recovery (?Notification),
 *            $compact (bool, optional): one summary line for the table instead of the down alert's status.
 */
$compact ??= false;
$sent = array_values(array_filter([$down, $recovery]));
$statuses = array_map(static fn (Notification $n): string => $n->status, $sent);

if ($sent === []) {
    $state = 'none';
    $label = t($compact ? 'emails.summary.none' : 'emails.summary.no_alert');
} elseif (in_array('failed', $statuses, true)) {
    $state = 'failed';
    $label = $compact ? t('emails.summary.failed') : ($down?->label() ?? $recovery->label());
} elseif (in_array('pending', $statuses, true)) {
    $state = 'pending';
    $retrying = array_filter($sent, static fn (Notification $n): bool => $n->isRetrying()) !== [];
    $label = $compact ? t($retrying ? 'emails.summary.retrying' : 'emails.summary.sending') : ($down?->label() ?? $recovery->label());
} else {
    $state = 'sent';
    $label = $compact
        ? t(match (true) {
            $down !== null && $recovery !== null => 'emails.summary.down_and_recovery',
            $down !== null => 'emails.summary.down',
            default => 'emails.summary.recovery',
        })
        : ($down?->label() ?? $recovery->label());
}

$recipient = ($down ?? $recovery)?->recipient;
?>
<span class="email-state email-state--<?= $state ?>">
    <span class="icon icon--mail" aria-hidden="true"></span><?= e($label) ?>
</span>
<?php if ($recipient !== null): ?>
    <span class="email-state__recipient"><?= e($recipient) ?></span>
<?php endif; ?>
