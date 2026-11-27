<?php
/**
 * Email delivery of one incident.
 * Variables: $down (?Notification), $recovery (?Notification),
 *            $compact (bool, optional): one summary line for the table instead of the down alert's status.
 */
$compact ??= false;
$sent = array_values(array_filter([$down, $recovery]));

if ($sent === []) {
    $state = 'none';
    $label = $compact ? 'None' : 'No email alert';
} elseif (in_array('failed', array_map(static fn (Notification $n): string => $n->status, $sent), true)) {
    $state = 'failed';
    $label = $compact ? 'Email failed' : ($down?->label() ?? $recovery->label());
} elseif (in_array('pending', array_map(static fn (Notification $n): string => $n->status, $sent), true)) {
    $state = 'pending';
    $retrying = array_filter($sent, static fn (Notification $n): bool => $n->isRetrying()) !== [];
    $label = $compact ? ($retrying ? 'Retrying…' : 'Sending…') : ($down?->label() ?? $recovery->label());
} else {
    $state = 'sent';
    $label = $compact
        ? match (true) {
            $down !== null && $recovery !== null => 'Down & recovery',
            $down !== null => 'Down alert',
            default => 'Recovery email',
        }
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
