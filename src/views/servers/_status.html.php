<?php
/**
 * Status badge for a server.
 * Variables: $server (Server), $long (bool, optional): "Operational" instead of "Up", for the server page.
 */
$long ??= false;

$status = $server->displayStatus();
$modifier = in_array($status, ['paused', 'up', 'down'], true) ? $status : 'pending';
$label = $modifier === 'up' && $long ? t('servers.status.operational') : t('servers.status.' . $modifier);
?>
<span class="badge badge--<?= $modifier ?>"><?= e($label) ?></span>
