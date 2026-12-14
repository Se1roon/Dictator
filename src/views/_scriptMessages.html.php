<?php
/**
 * Texts that scripts show on their own (public/scripts/modules/messages.js), in the page's language.
 * JSON_HEX_* keep "</script>" and quotes in a translation from ending the element early.
 */
$scriptMessages = [
    'networkError' => t('script.network_error'),
    'serverError' => t('script.server_error'),
    'statusChanged' => t('script.status_changed'),
    'reload' => t('script.reload'),
    'dismiss' => t('script.dismiss'),
    'required' => t('script.required'),
    'invalid' => t('script.invalid'),
];
?>
<script type="application/json" id="script-messages"><?= json_encode($scriptMessages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) ?></script>
