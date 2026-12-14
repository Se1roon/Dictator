<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/AlertSettingsRepository.php';
require_once dirname(__DIR__) . '/repositories/NotificationRepository.php';
require_once dirname(__DIR__) . '/repositories/ServerRepository.php';
require_once dirname(__DIR__) . '/mail/SmtpMailer.php';
require_once dirname(__DIR__) . '/mail/AlertEmails.php';

final class AlertSettingsController extends AppController
{
    private const FLASH_KEY = 'alert-settings-form';
    private const TEST_EMAIL_COOLDOWN_SECONDS = 10;

    public function index(): void
    {
        $user = $this->requireAuth();
        $settings = AlertSettingsRepository::getInstance()->forUser($user->id);
        $servers = ServerRepository::getInstance()->allForUser($user->id);

        $failedSubmit = Flash::pullData(self::FLASH_KEY);

        $values = $failedSubmit['values'] ?? [
            'recipient' => $settings->recipientEmail,
            'notifyDown' => $settings->notifyDown,
            'notifyRecovery' => $settings->notifyRecovery,
            'threshold' => $settings->failureThreshold,
        ];

        $this->renderApp('alertSettings', [
            'pageTitle' => t('app.page_title', ['page' => t('nav.alert_settings')]),
            'activeNav' => 'alert-settings',
            'breadcrumbs' => [t('nav.alert_settings')],
            'settings' => $settings,
            'values' => $values,
            'errors' => array_filter($failedSubmit['errors'] ?? [], 'is_string'),
            'serverCount' => count($servers),
            'coveredCount' => count(array_filter($servers, static fn (Server $server): bool => $server->alertsEnabled)),
        ]);
    }

    public function save(): void
    {
        $user = $this->requireAuth();
        $this->requireValidCsrfToken('/alert-settings');

        $values = [
            'recipient' => trim($this->postString('recipient')),
            'notifyDown' => $this->postString('notify_down') === '1',
            'notifyRecovery' => $this->postString('notify_recovery') === '1',
            'threshold' => trim($this->postString('threshold')),
        ];

        $errors = [];

        if ($values['recipient'] === '')
            $errors['recipient'] = t('alerts.validation.recipient_required');
        elseif (!SmtpMailer::isValidAddress($values['recipient']))
            $errors['recipient'] = t('alerts.validation.recipient_invalid');

        if (!ctype_digit($values['threshold']) || !in_array((int) $values['threshold'], AlertSettings::THRESHOLDS, true))
            $errors['threshold'] = t('alerts.validation.threshold_required');

        if ($errors !== []) {
            ## ? fetch(): 422 with a message per field, shown next to the fields without reloading
            if ($this->wantsJson())
                $this->respondJson(['error' => 'validation_failed', 'message' => t('form.check_fields'), 'errors' => $errors], 422);

            Flash::setData(self::FLASH_KEY, ['values' => $values, 'errors' => $errors]);
            $this->redirect('/alert-settings');
        }

        $settings = new AlertSettings(
            $user->id,
            $values['recipient'],
            $values['notifyDown'],
            $values['notifyRecovery'],
            (int) $values['threshold'],
        );
        AlertSettingsRepository::getInstance()->save($settings);

        if ($this->wantsJson())
            $this->respondJson([
                'message' => t('alerts.flash.saved'),
                'settings' => [
                    'recipientEmail' => $settings->recipientEmail,
                    'notifyDown' => $settings->notifyDown,
                    'notifyRecovery' => $settings->notifyRecovery,
                    'failureThreshold' => $settings->failureThreshold,
                ],
            ]);

        Flash::set('success', t('alerts.flash.saved'));
        $this->redirect('/alert-settings');
    }

    /**
     * Sends a test email to the saved recipient right away, so the result can be shown immediately.
     * A fetch() call gets JSON: 200 sent, 429 too soon after the previous one (with Retry-After),
     * 502 the mail server refused it.
     */
    public function sendTest(): void
    {
        $user = $this->requireAuth();

        ## ? Back to where the button was (this page or a server page); nothing else, so it can't send users off-site
        $returnTo = $this->postString('return_to');
        $returnTo = preg_match('~^/servers/\d+$~', $returnTo) ? $returnTo : '/alert-settings';

        $this->requireValidCsrfToken($returnTo);

        $notifications = NotificationRepository::getInstance();
        $lastTest = $notifications->lastCreatedAt($user->id, 'test');

        $waitSeconds = $lastTest !== null
            ? self::TEST_EMAIL_COOLDOWN_SECONDS - (time() - $lastTest->getTimestamp())
            : 0;

        if ($waitSeconds > 0) {
            if ($this->wantsJson()) {
                header('Retry-After: ' . $waitSeconds);
                $this->respondJson(['error' => 'too_many_requests', 'message' => t('alerts.flash.test_too_soon')], 429);
            }

            Flash::set('error', t('alerts.flash.test_too_soon'));
            $this->redirect($returnTo);
        }

        $settings = AlertSettingsRepository::getInstance()->forUser($user->id);
        $email = AlertEmails::fromEnvironment()->test($settings);
        $error = null;

        try {
            SmtpMailer::fromEnvironment()->send($settings->recipientEmail, $email['subject'], $email['body']);
        } catch (MailException $exception) {
            $error = $exception->getMessage();
        }

        $notifications->record($user->id, 'test', $settings->recipientEmail, $email['subject'], $email['body'], $error);

        $message = $error === null
            ? t('alerts.flash.test_sent', ['email' => $settings->recipientEmail])
            : t('alerts.flash.test_failed', ['error' => $error]);

        if ($this->wantsJson())
            $this->respondJson(
                $error === null ? ['message' => $message] : ['error' => 'mail_failed', 'message' => $message],
                $error === null ? 200 : 502,
            );

        Flash::set($error === null ? 'success' : 'error', $message);

        $this->redirect($returnTo);
    }
}
