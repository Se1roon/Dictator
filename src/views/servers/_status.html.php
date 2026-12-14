<?php
/**
 * Status badge for a server.
 * Variables: $server (Server), $long (bool, optional): "Operational" instead of "Up", for the server page.
 */
$long ??= false;
?>
<span class="badge badge--<?= e($server->displayStatus()) ?>"><?= e($server->statusLabel($long)) ?></span>
