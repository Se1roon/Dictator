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
?>
<dialog class="modal" id="<?= e($dialogId) ?>" aria-labelledby="<?= e($dialogId) ?>-title"
        data-close-url="<?= e($closeUrl) ?>" <?= $open ? 'open' : '' ?>>
    <div class="modal__header">
        <div>
            <h2 class="modal__title" id="<?= e($dialogId) ?>-title"><?= e($title) ?></h2>
            <p class="modal__subtitle"><?= e($subtitle) ?></p>
        </div>
        <a class="modal__close" href="<?= e($closeUrl) ?>" data-dialog-close aria-label="Close">
            <span class="icon icon--x" aria-hidden="true"></span>
        </a>
    </div>

    <form action="<?= e($action) ?>" method="post">
        <?= Csrf::field() ?>

        <div class="modal__body form">
            <div class="form__field">
                <label class="form__label" for="<?= $fieldId('name') ?>">Server name</label>
                <input class="form__input" type="text" id="<?= $fieldId('name') ?>" name="name"
                       value="<?= e($form->name) ?>" placeholder="Staging API" maxlength="100" required autofocus
                       <?= $invalid('name') ?>>
                <?= $error('name') ?>
                <p class="form__hint">A short, recognizable name for this server.</p>
            </div>

            <div class="form__field">
                <label class="form__label" for="<?= $fieldId('endpoint') ?>">Endpoint</label>
                <input class="form__input form__input--mono" type="text" id="<?= $fieldId('endpoint') ?>" name="endpoint"
                       value="<?= e($form->endpoint) ?>" placeholder="https://api.example.com/health"
                       maxlength="2048" required spellcheck="false" autocapitalize="off" autocomplete="off"
                       <?= $invalid('endpoint') ?>>
                <?= $error('endpoint') ?>
                <p class="form__hint">The URL or host you want to monitor. For TCP use host:port.</p>
            </div>

            <div class="form__grid">
                <div class="form__field">
                    <label class="form__label" for="<?= $fieldId('protocol') ?>">Monitoring protocol</label>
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
                    <label class="form__label" for="<?= $fieldId('interval') ?>">Check interval</label>
                    <div class="form__select-wrap">
                        <select class="form__input" id="<?= $fieldId('interval') ?>" name="interval" <?= $invalid('interval') ?>>
                            <?php foreach (Server::INTERVALS as $seconds => $label): ?>
                                <option value="<?= $seconds ?>" <?= (string) $form->interval === (string) $seconds ? 'selected' : '' ?>><?= e($label) ?></option>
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
                        Email alerts
                    </label>
                    <p class="toggle-row__text">Send <?= e(strtolower($alertSettings->kindsLabel())) ?> emails to <?= e($alertSettings->recipientEmail) ?>.</p>
                    <p class="toggle-row__text">
                        Alert after <?= e($alertSettings->failureThreshold === 1 ? 'the first failed check' : lcfirst($alertSettings->thresholdLabel())) ?>.
                        Uses your workspace <a href="/alert-settings">alert settings</a>.
                    </p>
                </div>
                <input class="switch" type="checkbox" role="switch" id="<?= $fieldId('alerts') ?>" name="alerts" value="1"
                       <?= $form->alertsEnabled ? 'checked' : '' ?>>
            </div>
        </div>

        <div class="modal__footer">
            <?php if ($deleteAction !== null): ?>
                <button class="button button--danger-text" type="submit" form="<?= e($dialogId) ?>-delete"
                        data-confirm="Delete “<?= e($serverName) ?>”? Its monitoring history will be deleted too.">
                    Delete server
                </button>
            <?php endif; ?>
            <a class="button button--secondary" href="<?= e($closeUrl) ?>" data-dialog-close>Cancel</a>
            <button class="button" type="submit"><?= e($submitLabel) ?></button>
        </div>
    </form>

    <?php if ($deleteAction !== null): ?>
        <form id="<?= e($dialogId) ?>-delete" action="<?= e($deleteAction) ?>" method="post" hidden>
            <?= Csrf::field() ?>
        </form>
    <?php endif; ?>
</dialog>
