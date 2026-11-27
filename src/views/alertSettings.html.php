<?php
/**
 * Alert settings. Variables: $settings (AlertSettings, as saved), $values (form values),
 * $errors (field => message), $serverCount, $coveredCount.
 */
$invalid = static fn (string $field): string => isset($errors[$field])
    ? 'aria-invalid="true" aria-describedby="' . $field . '-error"'
    : '';
?>
<header class="page-header">
    <div>
        <h1 class="page-header__title">Alert settings</h1>
        <p class="page-header__subtitle">Know when a server goes down. Know when it's back.</p>
    </div>
</header>

<form id="alert-settings-form" action="/alert-settings" method="post">
    <?= Csrf::field() ?>

    <section class="card settings-card" aria-labelledby="email-settings-title">
        <header class="settings-card__header">
            <span class="icon icon--mail settings-card__icon" aria-hidden="true"></span>
            <div class="settings-card__heading">
                <h2 class="settings-card__title" id="email-settings-title">Email notifications</h2>
                <p class="settings-card__text">Workspace defaults for servers with email alerts enabled.</p>
            </div>
            <span class="coverage">
                <?= $serverCount === 0 ? 'No servers yet' : e($coveredCount . ' of ' . $serverCount . ' servers covered') ?>
            </span>
        </header>

        <div class="settings-row">
            <div class="settings-row__label">
                <h3 class="settings-row__title">Notification recipient</h3>
                <p class="settings-row__text">Send server alerts to your team's inbox.</p>
            </div>
            <div class="settings-row__control form__field">
                <label class="form__label" for="recipient">Recipient email</label>
                <input class="form__input form__input--mono" type="email" id="recipient" name="recipient"
                       value="<?= e($values['recipient']) ?>" maxlength="254" required autocomplete="email"
                       <?= $invalid('recipient') ?>>
                <?php if (isset($errors['recipient'])): ?>
                    <p class="form__error" id="recipient-error"><?= e($errors['recipient']) ?></p>
                <?php endif; ?>
                <p class="form__hint">Used for both down and recovery notifications.</p>
            </div>
        </div>

        <div class="settings-row settings-row--toggle">
            <div class="settings-row__label">
                <label class="settings-row__title" for="notify-down">Down notifications</label>
                <p class="settings-row__text">Send an email when a server stops responding after the failure threshold.</p>
            </div>
            <input class="switch" type="checkbox" role="switch" id="notify-down" name="notify_down" value="1"
                   <?= $values['notifyDown'] ? 'checked' : '' ?>>
        </div>

        <div class="settings-row">
            <div class="settings-row__label">
                <h3 class="settings-row__title">Failure threshold</h3>
                <p class="settings-row__text">Avoid alerts for a single missed check.</p>
            </div>
            <div class="settings-row__control form__field">
                <label class="form__label" for="threshold">Notify after</label>
                <div class="form__select-wrap">
                    <select class="form__input" id="threshold" name="threshold" <?= $invalid('threshold') ?>>
                        <?php foreach (AlertSettings::THRESHOLDS as $count => $label): ?>
                            <option value="<?= $count ?>" <?= (string) $values['threshold'] === (string) $count ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span class="icon icon--chevron-down" aria-hidden="true"></span>
                </div>
                <?php if (isset($errors['threshold'])): ?>
                    <p class="form__error" id="threshold-error"><?= e($errors['threshold']) ?></p>
                <?php endif; ?>
                <p class="form__hint">A server is marked as down, and the alert goes out, after this many failed checks in a row.</p>
            </div>
        </div>

        <div class="settings-row settings-row--toggle">
            <div class="settings-row__label">
                <label class="settings-row__title" for="notify-recovery">Recovery notifications</label>
                <p class="settings-row__text">Send a recovery email as soon as a server responds successfully again.</p>
            </div>
            <input class="switch" type="checkbox" role="switch" id="notify-recovery" name="notify_recovery" value="1"
                   <?= $values['notifyRecovery'] ? 'checked' : '' ?>>
        </div>

        <div class="settings-row settings-row--toggle settings-row--action">
            <div class="settings-row__label">
                <h3 class="settings-row__title">Check your delivery</h3>
                <p class="settings-row__text">
                    Send a test notification to <span class="mono"><?= e($settings->recipientEmail) ?></span>. Your monitoring won't be interrupted.
                </p>
            </div>
            <button class="button button--secondary" type="submit" form="test-email-form">
                <span class="icon icon--send" aria-hidden="true"></span>
                Send test email
            </button>
        </div>
    </section>

    <footer class="settings-footer">
        <p class="settings-footer__note">
            <span class="icon icon--alert-circle" aria-hidden="true"></span>
            Changes apply to all servers with email alerts enabled.
        </p>
        <div class="settings-footer__actions">
            <a class="button button--secondary" href="/alert-settings">Cancel</a>
            <button class="button" type="submit">Save changes</button>
        </div>
    </footer>
</form>

<form id="test-email-form" action="/alert-settings/test" method="post" hidden>
    <?= Csrf::field() ?>
</form>
