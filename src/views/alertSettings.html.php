<?php
/**
 * Alert settings. Variables: $settings (AlertSettings, as saved), $values (form values),
 * $errors (field => message), $serverCount, $coveredCount.
 */
$invalid = static fn (string $field): string => isset($errors[$field])
    ? 'aria-invalid="true" aria-describedby="' . $field . '-error"'
    : '';

## ? Translated as one sentence; the address goes into its {email} slot in monospace
$testText = strtr(e(t('alerts.page.test_text')), [
    '{email}' => '<span class="mono" data-recipient-email>' . e($settings->recipientEmail) . '</span>',
]);
?>
<header class="page-header">
    <div>
        <h1 class="page-header__title"><?= e(t('nav.alert_settings')) ?></h1>
        <p class="page-header__subtitle"><?= e(t('alerts.page.subtitle')) ?></p>
    </div>
</header>

<form id="alert-settings-form" action="/alert-settings" method="post" data-fetch data-validate>
    <?= Csrf::field() ?>

    <section class="card settings-card" aria-labelledby="email-settings-title">
        <header class="settings-card__header">
            <span class="icon icon--mail settings-card__icon" aria-hidden="true"></span>
            <div class="settings-card__heading">
                <h2 class="settings-card__title" id="email-settings-title"><?= e(t('alerts.page.email_notifications')) ?></h2>
                <p class="settings-card__text"><?= e(t('alerts.page.defaults')) ?></p>
            </div>
            <span class="coverage">
                <?= e($serverCount === 0
                    ? t('alerts.page.no_servers')
                    : tn('alerts.covered', $serverCount, ['covered' => $coveredCount])) ?>
            </span>
        </header>

        <div class="settings-row">
            <div class="settings-row__label">
                <h3 class="settings-row__title"><?= e(t('alerts.page.recipient_title')) ?></h3>
                <p class="settings-row__text"><?= e(t('alerts.page.recipient_text')) ?></p>
            </div>
            <div class="settings-row__control form__field">
                <label class="form__label" for="recipient"><?= e(t('alerts.page.recipient_label')) ?></label>
                <input class="form__input form__input--mono" type="email" id="recipient" name="recipient"
                       value="<?= e($values['recipient']) ?>" maxlength="254" required autocomplete="email"
                       <?= errorMessages(['required' => t('alerts.validation.recipient_required'), 'invalid' => t('alerts.validation.recipient_invalid')]) ?>
                       <?= $invalid('recipient') ?>>
                <?php if (isset($errors['recipient'])): ?>
                    <p class="form__error" id="recipient-error"><?= e($errors['recipient']) ?></p>
                <?php endif; ?>
                <p class="form__hint"><?= e(t('alerts.page.recipient_hint')) ?></p>
            </div>
        </div>

        <div class="settings-row settings-row--toggle">
            <div class="settings-row__label">
                <label class="settings-row__title" for="notify-down"><?= e(t('alerts.page.down_title')) ?></label>
                <p class="settings-row__text"><?= e(t('alerts.page.down_text')) ?></p>
            </div>
            <input class="switch" type="checkbox" role="switch" id="notify-down" name="notify_down" value="1"
                   <?= $values['notifyDown'] ? 'checked' : '' ?>>
        </div>

        <div class="settings-row">
            <div class="settings-row__label">
                <h3 class="settings-row__title"><?= e(t('alerts.page.threshold_title')) ?></h3>
                <p class="settings-row__text"><?= e(t('alerts.page.threshold_text')) ?></p>
            </div>
            <div class="settings-row__control form__field">
                <label class="form__label" for="threshold"><?= e(t('alerts.page.threshold_label')) ?></label>
                <div class="form__select-wrap">
                    <select class="form__input" id="threshold" name="threshold" <?= $invalid('threshold') ?>>
                        <?php foreach (AlertSettings::THRESHOLDS as $count): ?>
                            <option value="<?= $count ?>" <?= (string) $values['threshold'] === (string) $count ? 'selected' : '' ?>><?= e(AlertSettings::thresholdLabelFor($count)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="icon icon--chevron-down" aria-hidden="true"></span>
                </div>
                <?php if (isset($errors['threshold'])): ?>
                    <p class="form__error" id="threshold-error"><?= e($errors['threshold']) ?></p>
                <?php endif; ?>
                <p class="form__hint"><?= e(t('alerts.page.threshold_hint')) ?></p>
            </div>
        </div>

        <div class="settings-row settings-row--toggle">
            <div class="settings-row__label">
                <label class="settings-row__title" for="notify-recovery"><?= e(t('alerts.page.recovery_title')) ?></label>
                <p class="settings-row__text"><?= e(t('alerts.page.recovery_text')) ?></p>
            </div>
            <input class="switch" type="checkbox" role="switch" id="notify-recovery" name="notify_recovery" value="1"
                   <?= $values['notifyRecovery'] ? 'checked' : '' ?>>
        </div>

        <div class="settings-row settings-row--toggle settings-row--action">
            <div class="settings-row__label">
                <h3 class="settings-row__title"><?= e(t('alerts.page.test_title')) ?></h3>
                <p class="settings-row__text"><?= $testText ?></p>
            </div>
            <button class="button button--secondary" type="submit" form="test-email-form" data-busy-label="<?= e(t('alerts.sending')) ?>">
                <span class="icon icon--send" aria-hidden="true"></span>
                <?= e(t('alerts.send_test')) ?>
            </button>
        </div>
    </section>

    <footer class="settings-footer">
        <p class="settings-footer__note">
            <span class="icon icon--alert-circle" aria-hidden="true"></span>
            <?= e(t('alerts.page.applies_to_all')) ?>
        </p>
        <div class="settings-footer__actions">
            <a class="button button--secondary" href="/alert-settings"><?= e(t('alerts.page.cancel')) ?></a>
            <button class="button" type="submit" data-busy-label="<?= e(t('alerts.page.saving')) ?>"><?= e(t('alerts.page.save')) ?></button>
        </div>
    </footer>
</form>

<form id="test-email-form" action="/alert-settings/test" method="post" hidden data-fetch>
    <?= Csrf::field() ?>
</form>
