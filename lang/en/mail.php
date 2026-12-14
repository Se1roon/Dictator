<?php

/**
 * Email subjects and bodies (plain text).
 */
return [
    'mail.signature' => 'Dictator uptime monitor',
    'mail.alert_settings' => 'Change your alert settings: {url}',
    'mail.hi' => 'Hi {name},',
    'mail.view_incident' => 'View the incident: {url}',

    'mail.label.endpoint' => 'Endpoint',
    'mail.label.problem' => 'Problem',
    'mail.label.down_since' => 'Down since',
    'mail.label.problem_was' => 'Problem was',
    'mail.label.down_from' => 'Down from',
    'mail.label.back_at' => 'Back at',
    'mail.label.downtime' => 'Downtime',
    'mail.label.down_alerts' => 'Down alerts',
    'mail.label.recovery_emails' => 'Recovery emails',

    'mail.down.subject' => '[Dictator] {name} is DOWN',
    'mail.down.intro' => '{name} is down.',
    'mail.down.since' => '{time} (after {failures})',
    'mail.down.failures' => ['one' => 'the first failed check', 'other' => '{count} failed checks in a row'],
    'mail.down.next' => "You'll get another email when it's back up.",

    'mail.recovery.subject' => '[Dictator] {name} is back up',
    'mail.recovery.intro' => '{name} is responding again.',

    'mail.test.subject' => '[Dictator] Test email',
    'mail.test.intro' => 'This is a test email from Dictator. Your alert emails will arrive here.',
    'mail.test.down_on' => ['one' => 'on, after 1 failed check', 'other' => 'on, after {count} consecutive failed checks'],
    'mail.test.on' => 'on',
    'mail.test.off' => 'off',

    'mail.welcome.subject' => '[Dictator] Your account is ready',
    'mail.welcome.ready' => 'Your Dictator account ({email}) is ready. Sign in here:',
    'mail.welcome.not_you' => "If you didn't sign up, someone else used your email address. You can take the account over",
    'mail.welcome.take_over' => 'by choosing a new password: {url}',

    'mail.exists.subject' => '[Dictator] You already have an account',
    'mail.exists.attempt' => 'Someone, hopefully you, tried to sign up for Dictator with {email}.',
    'mail.exists.nothing_changed' => 'This address already has an account, so nothing was created or changed.',
    'mail.exists.sign_in' => 'Sign in: {url}',
    'mail.exists.forgot' => 'Forgot your password? {url}',
    'mail.exists.ignore' => "If this wasn't you, you can ignore this email. Your account and password stay the same.",

    'mail.reset.subject' => '[Dictator] Reset your password',
    'mail.reset.requested' => 'Someone, hopefully you, asked to reset the password of your Dictator account ({email}).',
    'mail.reset.choose' => 'Choose a new password here. The link works once and expires in {minutes} minutes:',
    'mail.reset.ignore' => "If you didn't ask for this, you can ignore this email. Your password stays the same.",

    'mail.changed.subject' => '[Dictator] Your password was changed',
    'mail.changed.changed' => 'The password of your Dictator account ({email}) was just changed,',
    'mail.changed.signed_out' => 'and every other sign-in to the account was ended.',
    'mail.changed.not_you' => "If this wasn't you, reset your password right away: {url}",
];
