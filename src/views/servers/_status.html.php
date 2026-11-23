<?php
/**
 * Status badge for a server. Variables: $server (Server).
 * Until the check worker exists, an active server is "Pending".
 */
?>
<?php if ($server->isPaused()): ?>
    <span class="badge badge--paused">Paused</span>
<?php else: ?>
    <span class="badge badge--pending">Pending</span>
<?php endif; ?>
