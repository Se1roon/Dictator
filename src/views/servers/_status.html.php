<?php
/**
 * Status badge for a server.
 * Variables: $server (Server), $long (bool, optional): "Operational" instead of "Up", for the server page.
 */
$long ??= false;

[$modifier, $label] = match ($server->displayStatus()) {
    'paused' => ['paused', 'Paused'],
    'up' => ['up', $long ? 'Operational' : 'Up'],
    'down' => ['down', 'Down'],
    default => ['pending', 'Pending'],
};
?>
<span class="badge badge--<?= $modifier ?>"><?= $label ?></span>
