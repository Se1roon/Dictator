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
            'pageTitle' => 'Dictator | Alert settings',
            'activeNav' => 'alert-settings',
            'breadcrumbs' => ['Alert settings'],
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
            $errors['recipient'] = 'Enter the email address alerts should go to.';
        elseif (!SmtpMailer::isValidAddress($values['recipient']))
            $errors['recipient'] = 'Enter a valid email address.';

        if (!ctype_digit($values['threshold']) || !array_key_exists((int) $values['threshold'], AlertSettings::THRESHOLDS))
            $errors['threshold'] = 'Choose after how many failed checks to alert.';

        if ($errors !== []) {
            Flash::setData(self::FLASH_KEY, ['values' => $values, 'errors' => $errors]);
            $this->redirect('/alert-settings');
        }

        AlertSettingsRepository::getInstance()->save(new AlertSettings(
            $user->id,
            $values['recipient'],
            $values['notifyDown'],
            $values['notifyRecovery'],
            (int) $values['threshold'],
        ));

        Flash::set('success', 'Alert settings saved.');
        $this->redirect('/alert-settings');
    }

    /**
     * Sends a test email to the saved recipient right away, so the result can be shown immediately.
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

        if ($lastTest !== null && time() - $lastTest->getTimestamp() < self::TEST_EMAIL_COOLDOWN_SECONDS) {
            Flash::set('error', 'A test email was just sent. Please wait a few seconds before sending another.');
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

        if ($error === null)
            Flash::set('success', 'Test email sent to ' . $settings->recipientEmail . '.');
        else
            Flash::set('error', 'The test email could not be sent: ' . $error);

        $this->redirect($returnTo);
    }
}
