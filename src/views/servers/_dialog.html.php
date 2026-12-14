<?php
/**
 * Add server / Edit server dialog.
 *
 * Variables:
 *   $dialogId, $title, $subtitle, $action, $submitLabel
 *   $form       ServerForm (values + errors)
 *   $open       bool: render already open (/servers/new, /servers/{id}/edit, or after a failed submit)
 *   $closeUrl   where Cancel / × go without JavaScript, and the URL shown after closing with JavaScript
 *   $alertSettings AlertSettings: recipient and threshold shown in the "Email alerts" text
 *   $deleteAction, $serverName  only for Edit: shows "Delete server"
 */

$deleteAction ??= null;
$errors = $form->errors;
$fieldId = static fn (string $name): string => $dialogId . '-' . $name;
$invalid = static fn (string $name): string => isset($errors[$name])
    ? 'aria-invalid="true" aria-describedby="' . e($dialogId . '-' . $name . '-error') . '"'
    : '';
$error = static fn (string $name): string => isset($errors[$name])
    ? '<p class="form__error" id="' . e($dialogId . '-' . $name . '-error') . '">' . e($errors[$name]) . '</p>'
    : '';

## ? Translated as a whole sentence; the link goes into its {link} slot
$usesSettings = strtr(e(t('servers.dialog.uses_settings')), [
    '{link}' => '<a href="/alert-settings">' . e(t('servers.dialog.alert_settings_link')) . '</a>',
]);
?>
<dialog class="modal" id="<?= e($dialogId) ?>" aria-labelledby="<?= e($dialogId) ?>-title"
        data-close-url="<?= e($closeUrl) ?>" <?= $open ? 'open' : '' ?>>
    <div class="modal__header">
        <div>
            <h2 class="modal__title" id="<?= e($dialogId) ?>-title"><?= e($title) ?></h2>
            <p class="modal__subtitle"><?= e($subtitle) ?></p>
        </div>
        <a class="modal__close" href="<?= e($closeUrl) ?>" data-dialog-close aria-label="<?= e(t('servers.dialog.close')) ?>">
            <span class="icon icon--x" aria-hidden="true"></span>
        </a>
    </div>

    <form action="<?= e($action) ?>" method="post" data-validate>
        <?= Csrf::field() ?>

        <div class="modal__body form">
            <div class="form__field">
                <label class="form__label" for="<?= $fieldId('name') ?>"><?= e(t('servers.dialog.name')) ?></label>
                <input class="form__input" type="text" id="<?= $fieldId('name') ?>" name="name"
                       value="<?= e($form->name) ?>" placeholder="<?= e(t('servers.dialog.name_placeholder')) ?>" maxlength="100" required autofocus
                       <?= ServerForm::fieldAttributes('name') ?>
                       <?= $invalid('name') ?>>
                <?= $error('name') ?>
                <p class="form__hint"><?= e(t('servers.dialog.name_hint')) ?></p>
            </div>

            <div class="form__field">
                <label class="form__label" for="<?= $fieldId('endpoint') ?>"><?= e(t('servers.dialog.endpoint')) ?></label>
                <input class="form__input form__input--mono" type="text" id="<?= $fieldId('endpoint') ?>" name="endpoint"
                       value="<?= e($form->endpoint) ?>" placeholder="https://api.example.com/health"
                       maxlength="2048" required spellcheck="false" autocapitalize="off" autocomplete="off"
                       <?= ServerForm::fieldAttributes('endpoint', $fieldId('protocol')) ?>
                       <?= $invalid('endpoint') ?>>
                <?= $error('endpoint') ?>
                <p class="form__hint"><?= e(t('servers.dialog.endpoint_hint')) ?></p>
            </div>

            <div class="form__grid">
                <div class="form__field">
                    <label class="form__label" for="<?= $fieldId('protocol') ?>"><?= e(t('servers.dialog.protocol')) ?></label>
                    <div class="form__select-wrap">
                        <select class="form__input" id="<?= $fieldId('protocol') ?>" name="protocol"
                                data-protocol-select="<?= $fieldId('endpoint') ?>" <?= $invalid('protocol') ?>>
                            <?php foreach (Server::PROTOCOLS as $value => $label): ?>
                                <option value="<?= e($value) ?>" <?= $form->protocol === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="icon icon--chevron-down" aria-hidden="true"></span>
                    </div>
                    <?= $error('protocol') ?>
                </div>

                <div class="form__field">
                    <label class="form__label" for="<?= $fieldId('interval') ?>"><?= e(t('servers.overview.check_interval')) ?></label>
                    <div class="form__select-wrap">
                        <select class="form__input" id="<?= $fieldId('interval') ?>" name="interval" <?= $invalid('interval') ?>>
                            <?php foreach (Server::INTERVALS as $seconds): ?>
                                <option value="<?= $seconds ?>" <?= (string) $form->interval === (string) $seconds ? 'selected' : '' ?>><?= e(Server::intervalLabelFor($seconds)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="icon icon--chevron-down" aria-hidden="true"></span>
                    </div>
                    <?= $error('interval') ?>
                </div>
            </div>

            <hr class="form__divider">

            <div class="toggle-row">
                <div>
                    <label class="toggle-row__label" for="<?= $fieldId('alerts') ?>">
                        <span class="icon icon--mail" aria-hidden="true"></span>
                        <?= e(t('servers.overview.email_alerts')) ?>
                    </label>
                    <p class="toggle-row__text"><?= e(t('servers.dialog.sends.' . $alertSettings->kinds(), ['email' => $alertSettings->recipientEmail])) ?></p>
                    <p class="toggle-row__text">
                        <?= e(tn('alerts.alert_after', $alertSettings->failureThreshold)) ?>
                        <?= $usesSettings ?>
                    </p>
                </div>
                <input class="switch" type="checkbox" role="switch" id="<?= $fieldId('alerts') ?>" name="alerts" value="1"
                       <?= $form->alertsEnabled ? 'checked' : '' ?>>
            </div>
        </div>

        <div class="modal__footer">
            <?php if ($deleteAction !== null): ?>
                <button class="button button--danger-text" type="submit" form="<?= e($dialogId) ?>-delete"
                        data-confirm="<?= e(t('servers.dialog.delete_confirm', ['name' => $serverName])) ?>">
                    <?= e(t('servers.dialog.delete')) ?>
                </button>
            <?php endif; ?>
            <a class="button button--secondary" href="<?= e($closeUrl) ?>" data-dialog-close><?= e(t('servers.dialog.cancel')) ?></a>
            <button class="button" type="submit"><?= e($submitLabel) ?></button>
        </div>
    </form>

    <?php if ($deleteAction !== null): ?>
        <form id="<?= e($dialogId) ?>-delete" action="<?= e($deleteAction) ?>" method="post" hidden>
            <?= Csrf::field() ?>
        </form>
    <?php endif; ?>
</dialog>
