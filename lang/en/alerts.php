<?php

/**
 * Alert settings: the page, thresholds, which emails are on, and the phrases other pages build from them.
 */
return [
    'alerts.threshold' => ['one' => '1 failed check', 'other' => '{count} consecutive failed checks'],
    'alerts.kinds.both' => 'Down & recovery',
    'alerts.kinds.down' => 'Down only',
    'alerts.kinds.recovery' => 'Recovery only',
    'alerts.kinds.off' => 'Off',
    'alerts.notify_after' => [
        'one' => 'Notify after the first failed check.',
        'other' => 'Notify after {count} consecutive failed checks.',
    ],
    'alerts.alert_after' => [
        'one' => 'Alert after the first failed check.',
        'other' => 'Alert after {count} consecutive failed checks.',
    ],
    'alerts.covered' => [
        'one' => '{covered} of {count} server covered',
        'other' => '{covered} of {count} servers covered',
    ],
    'alerts.send_test' => 'Send test email',
    'alerts.sending' => 'Sending…',

    'alerts.page.subtitle' => "Know when a server goes down. Know when it's back.",
    'alerts.page.email_notifications' => 'Email notifications',
    'alerts.page.defaults' => 'Workspace defaults for servers with email alerts enabled.',
    'alerts.page.no_servers' => 'No servers yet',
    'alerts.page.recipient_title' => 'Notification recipient',
    'alerts.page.recipient_text' => "Send server alerts to your team's inbox.",
    'alerts.page.recipient_label' => 'Recipient email',
    'alerts.page.recipient_hint' => 'Used for both down and recovery notifications.',
    'alerts.page.down_title' => 'Down notifications',
    'alerts.page.down_text' => 'Send an email when a server stops responding after the failure threshold.',
    'alerts.page.threshold_title' => 'Failure threshold',
    'alerts.page.threshold_text' => 'Avoid alerts for a single missed check.',
    'alerts.page.threshold_label' => 'Notify after',
    'alerts.page.threshold_hint' => 'A server is marked as down, and the alert goes out, after this many failed checks in a row.',
    'alerts.page.recovery_title' => 'Recovery notifications',
    'alerts.page.recovery_text' => 'Send a recovery email as soon as a server responds successfully again.',
    'alerts.page.test_title' => 'Check your delivery',
    'alerts.page.test_text' => "Send a test notification to {email}. Your monitoring won't be interrupted.",
    'alerts.page.applies_to_all' => 'Changes apply to all servers with email alerts enabled.',
    'alerts.page.cancel' => 'Cancel',
    'alerts.page.save' => 'Save changes',
    'alerts.page.saving' => 'Saving…',

    'alerts.validation.recipient_required' => 'Enter the email address alerts should go to.',
    'alerts.validation.recipient_invalid' => 'Enter a valid email address.',
    'alerts.validation.threshold_required' => 'Choose after how many failed checks to alert.',

    'alerts.flash.saved' => 'Alert settings saved.',
    'alerts.flash.test_too_soon' => 'A test email was just sent. Please wait a few seconds before sending another.',
    'alerts.flash.test_sent' => 'Test email sent to {email}.',
    'alerts.flash.test_failed' => 'The test email could not be sent: {error}',
];
