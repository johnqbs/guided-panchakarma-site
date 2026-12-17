<?php
/**
 * Registration handler for register.html.
 * Sends one notification to both organizers and an acknowledgment to the
 * participant, then redirects to thank-you.html (or back to the form on failure).
 * Settings: config.php (+ optional config.local.php). Needs PHP 7.4 or newer.
 */
declare(strict_types=1);

require __DIR__ . '/config.php';

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

function go(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    go('register.html');
}

/* ---------- Spam checks ---------- */

// Honeypot: people never see this field. Pretend success so bots learn nothing.
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    go($SUCCESS_URL);
}

// Time-to-submit: register.html stamps the load time with JS. Visitors without
// JS send no stamp; they are let through and the notification says so.
$startedRaw = (string) ($_POST['started'] ?? '');
$timingNote = '';
if (ctype_digit($startedRaw)) {
    $elapsed = time() - (int) $startedRaw;
    if ($elapsed < $MIN_SECONDS) {
        go($SUCCESS_URL);
    }
} else {
    $timingNote = 'No load-time stamp (JavaScript was off), so the timing check was skipped.';
}

/* ---------- Validation ---------- */

/** Single-line text: trimmed, control characters refused (blocks header injection). */
function line(string $key, int $max, bool $required): ?string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return null;
    }
    $v = trim($v);
    if ($v === '') {
        return $required ? null : '';
    }
    if (preg_match('/[\x00-\x1F\x7F]/u', $v) || !mb_check_encoding($v, 'UTF-8') || mb_strlen($v) > $max) {
        return null;
    }
    return $v;
}

$errors = [];
$first   = line('first_name', 80, true);
$last    = line('last_name', 80, true);
$emailIn = line('email', 160, true);
$phone   = line('phone', 40, true);
$country = line('country', 100, true);
$heard   = line('heard', 80, false);

$email = $emailIn !== null ? filter_var($emailIn, FILTER_VALIDATE_EMAIL) : false;
if ($first === null)   { $errors[] = 'first_name'; }
if ($last === null)    { $errors[] = 'last_name'; }
if ($email === false)  { $errors[] = 'email'; }
if ($phone === null || !preg_match('/^[0-9+().\-\s]{6,40}$/', $phone)) { $errors[] = 'phone'; }
if ($country === null) { $errors[] = 'country'; }

$travelOptions = [
    'alone'     => 'Traveling alone',
    'companion' => 'Traveling with a companion',
    'undecided' => 'Not yet decided',
];
$travelKey = (string) ($_POST['travel'] ?? '');
$travel = $travelOptions[$travelKey] ?? '';

$heardOptions = [
    'Marisa / Sheltering Skys', 'Eva / The Compassionate Ayurvedist', 'Email newsletter',
    'Social media', 'Friend or referral', 'Other',
];
if ($heard === null || ($heard !== '' && !in_array($heard, $heardOptions, true))) {
    $heard = '';
}

$comments = $_POST['comments'] ?? '';
if (!is_string($comments) || !mb_check_encoding($comments, 'UTF-8')) {
    $comments = '';
}
$comments = trim(preg_replace('/[^\P{C}\n\t]/u', '', str_replace("\r\n", "\n", $comments)) ?? '');
if (mb_strlen($comments) > 5000) {
    $comments = mb_substr($comments, 0, 5000) . '…';
}

if (($_POST['policy'] ?? '') !== 'yes')  { $errors[] = 'policy'; }
if (($_POST['consent'] ?? '') !== 'yes') { $errors[] = 'consent'; }

if ($errors) {
    error_log('[registration] rejected, invalid fields: ' . implode(', ', $errors));
    go($ERROR_URL);
}

/* ---------- Emails ---------- */

function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

$fullName = $first . ' ' . $last;
$received = gmdate('F j, Y, H:i') . ' UTC';

$rows = [
    'First name'                 => $first,
    'Last name'                  => $last,
    'Email address'              => $email,
    'Phone / WhatsApp'           => $phone,
    'Country of residence'       => $country,
    'Traveling'                  => $travel !== '' ? $travel : '(not answered)',
    'How did you hear about us?' => $heard !== '' ? $heard : '(not answered)',
    'Questions or comments'      => $comments !== '' ? $comments : '(none)',
    'Agreed to policy'           => 'Yes',
    'Consent to be contacted'    => 'Yes',
    'Received'                   => $received,
];
if ($timingNote !== '') {
    $rows['Note'] = $timingNote;
}

// Notification to the organizers.
$tableRows = '';
$textRows = '';
foreach ($rows as $label => $value) {
    $tableRows .= '<tr><th style="text-align:left;vertical-align:top;padding:10px 16px 10px 0;border-bottom:1px solid #DDD3C1;'
        . 'font:600 12px/1.5 Arial,sans-serif;letter-spacing:.08em;text-transform:uppercase;color:#6B6257;white-space:nowrap">'
        . e($label) . '</th><td style="padding:10px 0;border-bottom:1px solid #DDD3C1;font:15px/1.6 Arial,sans-serif;color:#2B2620">'
        . nl2br(e((string) $value)) . '</td></tr>';
    $textRows .= $label . ': ' . $value . "\n";
}
$notifyHtml = '<!doctype html><html><body style="margin:0;padding:24px;background:#F6F1E7">'
    . '<div style="max-width:640px;margin:0 auto;background:#FBF8F2;border:1px solid #DDD3C1;padding:28px 32px">'
    . '<p style="margin:0 0 4px;font:600 12px/1.5 Arial,sans-serif;letter-spacing:.14em;text-transform:uppercase;color:#556030">New registration</p>'
    . '<h1 style="margin:0 0 20px;font:500 26px/1.2 Georgia,serif;color:#2B2620">' . e($fullName) . '</h1>'
    . '<table role="presentation" style="border-collapse:collapse;width:100%">' . $tableRows . '</table>'
    . '<p style="margin:20px 0 0;font:13px/1.6 Arial,sans-serif;color:#6B6257">Reply to this email to write to ' . e($first) . ' directly.</p>'
    . '</div></body></html>';
$notifyText = "New registration: The Guided Panchakarma Experience\n\n" . $textRows
    . "\nReply to this email to write to " . $first . " directly.\n";
$notifySubject = 'New registration: ' . $fullName . ' (Guided Panchakarma 2027)';

// Acknowledgment to the participant (copy from reference/mock-confirmation-email.html).
$ackBody = 'Thank you for your interest in The Guided Panchakarma Experience in Kerala, March 3–17, 2027. '
    . 'We have received your registration and will contact you personally with payment details, preparation '
    . 'information and answers to your questions. Your place is reserved once the USD 500 deposit is received.';
$ackHtml = '<!doctype html><html><body style="margin:0;padding:24px 12px;background:#EAE3D5">'
    . '<div style="max-width:584px;margin:0 auto;background:#F6F1E7;border:1px solid #DDD3C1;padding:40px 40px 36px">'
    . '<div style="font:500 18px/1.4 Georgia,serif;letter-spacing:.04em;color:#2B2620;padding-bottom:20px;margin-bottom:28px;border-bottom:1px solid #DDD3C1">The Guided Panchakarma Experience</div>'
    . '<p style="margin:0 0 16px;font:16px/1.7 Arial,sans-serif;color:#2B2620">Dear ' . e($first) . ',</p>'
    . '<p style="margin:0 0 24px;font:16px/1.7 Arial,sans-serif;color:#2B2620">' . e($ackBody) . '</p>'
    . '<p style="margin:0;font:16px/1.7 Arial,sans-serif;color:#2B2620">With warmth,</p>'
    . '<p style="margin:0 0 24px;font:italic 28px/1.3 Georgia,serif;color:#2B2620">Marisa &amp; Eva</p>'
    . '<div style="font:12px/1.6 Arial,sans-serif;color:#6B6257;padding-top:16px;border-top:1px solid #DDD3C1">'
    . 'Sheltering Skys Ayurveda · <a href="tel:+14153103633" style="color:#6B6257">+1 415-310-3633</a><br>'
    . 'The Compassionate Ayurvedist · <a href="tel:+12507197324" style="color:#6B6257">+1 250-719-7324</a></div>'
    . '</div></body></html>';
$ackText = "Dear {$first},\n\n{$ackBody}\n\nWith warmth,\nMarisa & Eva\n\n"
    . "Sheltering Skys Ayurveda · +1 415-310-3633\nThe Compassionate Ayurvedist · +1 250-719-7324\n";

/* ---------- Sending ---------- */

function encodeHeader(string $s): string
{
    return preg_match('/[^\x20-\x7E]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

function formatAddress(string $email, string $name = ''): string
{
    if ($name === '') {
        return $email;
    }
    $n = preg_match('/[^\x20-\x7E]/', $name) ? encodeHeader($name) : '"' . addcslashes($name, '"\\') . '"';
    return $n . ' <' . $email . '>';
}

/** Loads PHPMailer from Composer (vendor/) or a manual copy in lib/PHPMailer/. */
function loadPhpMailer(): bool
{
    if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
        return true;
    }
    if (is_file(__DIR__ . '/vendor/autoload.php')) {
        require_once __DIR__ . '/vendor/autoload.php';
    } elseif (is_file(__DIR__ . '/lib/PHPMailer/src/PHPMailer.php')) {
        require_once __DIR__ . '/lib/PHPMailer/src/Exception.php';
        require_once __DIR__ . '/lib/PHPMailer/src/PHPMailer.php';
        require_once __DIR__ . '/lib/PHPMailer/src/SMTP.php';
    }
    return class_exists('PHPMailer\\PHPMailer\\PHPMailer');
}

/**
 * @param string[] $to
 * @param string[] $replyTo
 */
function sendMail(array $to, string $subject, string $html, string $text, array $replyTo, string $fromName): bool
{
    global $FROM_EMAIL, $SMTP;

    if (!empty($SMTP['host'])) {
        if (!loadPhpMailer()) {
            error_log('[registration] SMTP is configured but PHPMailer is not installed; falling back to mail().');
        } else {
            try {
                $m = new PHPMailer\PHPMailer\PHPMailer(true);
                $m->isSMTP();
                $m->Host = $SMTP['host'];
                $m->Port = (int) $SMTP['port'];
                if ($SMTP['username'] !== '') {
                    $m->SMTPAuth = true;
                    $m->Username = $SMTP['username'];
                    $m->Password = $SMTP['password'];
                }
                $m->SMTPSecure = $SMTP['secure'] === 'ssl'
                    ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                    : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                $m->CharSet = 'UTF-8';
                $m->setFrom($FROM_EMAIL, $fromName);
                foreach ($to as $addr) {
                    $m->addAddress($addr);
                }
                foreach ($replyTo as $addr) {
                    $m->addReplyTo($addr);
                }
                $m->Subject = $subject;
                $m->isHTML(true);
                $m->Body = $html;
                $m->AltBody = $text;
                return $m->send();
            } catch (Throwable $ex) {
                error_log('[registration] SMTP send failed: ' . $ex->getMessage());
                return false;
            }
        }
    }

    $boundary = 'gp_' . bin2hex(random_bytes(12));
    $headers = [
        'MIME-Version: 1.0',
        'From: ' . formatAddress($FROM_EMAIL, $fromName),
        'Reply-To: ' . implode(', ', $replyTo),
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'X-Mailer: GuidedPanchakarma',
    ];
    $body = "--{$boundary}\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($text)) . "\r\n"
        . "--{$boundary}\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html)) . "\r\n"
        . "--{$boundary}--\r\n";

    $params = filter_var($FROM_EMAIL, FILTER_VALIDATE_EMAIL) ? '-f' . $FROM_EMAIL : '';
    $ok = mail(implode(', ', $to), encodeHeader($subject), $body, implode("\r\n", $headers), $params);
    if (!$ok) {
        error_log('[registration] mail() failed for: ' . implode(', ', $to));
    }
    return $ok;
}

$notified = sendMail($RECIPIENTS, $notifySubject, $notifyHtml, $notifyText, [$email], $FROM_NAME);
if (!$notified) {
    go($ERROR_URL);
}

// The organizers have the registration; a failed acknowledgment is logged but
// does not show the visitor an error.
if (!sendMail([$email], $ACK_SUBJECT, $ackHtml, $ackText, $ACK_REPLY_TO, $ACK_FROM_NAME)) {
    error_log('[registration] acknowledgment failed for a registration (organizers were notified).');
}

go($SUCCESS_URL);
