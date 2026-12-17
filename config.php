<?php
/**
 * Settings for send.php.
 *
 * Do not put passwords in this file. Put them in config.local.php (git-ignored,
 * see config.local.example.php) or in the server environment (SMTP_PASS).
 */

// Who receives each registration. Both get the same email.
$RECIPIENTS = ['Marisa@ShelteringSkys.com', 'TheCompassionateAyurvedist@gmail.com'];

// The sender address must belong to the domain the site is hosted on,
// otherwise many providers will mark the emails as spam.
$FROM_EMAIL = 'no-reply@yourdomain.com'; // [FINAL-DOMAIN] change before launch
$FROM_NAME  = 'The Guided Panchakarma Experience';

// Sender name on the acknowledgment the participant receives (the mock says "From: Marisa & Eva").
$ACK_FROM_NAME = 'Marisa & Eva';
$ACK_SUBJECT   = 'Your Guided Panchakarma Journey Begins Here';

// Where the participant's reply to the acknowledgment goes.
$ACK_REPLY_TO = $RECIPIENTS;

// Optional SMTP. Leave SMTP_HOST empty to use PHP mail().
// SMTP needs PHPMailer (see README.md).
$SMTP = [
    'host'     => getenv('SMTP_HOST') ?: '',
    'port'     => (int) (getenv('SMTP_PORT') ?: 587),
    'secure'   => getenv('SMTP_SECURE') ?: 'tls', // 'tls' (STARTTLS, port 587) or 'ssl' (port 465)
    'username' => getenv('SMTP_USER') ?: '',
    'password' => getenv('SMTP_PASS') ?: '',
];

// Submissions faster than this many seconds after the page loaded are treated as bots.
$MIN_SECONDS = 3;

// Pages to send the visitor to.
$SUCCESS_URL = 'thank-you.html';
$ERROR_URL   = 'register.html?error=1#form-error';

// Local overrides (passwords, test recipients). Never commit this file.
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}
