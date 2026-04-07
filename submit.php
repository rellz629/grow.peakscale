<?php
header('Content-Type: application/json');

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// ── Rate limiting (per-IP, file-based) ──────────────────
$rateLimitDir = sys_get_temp_dir() . '/peakscale_ratelimit';
if (!is_dir($rateLimitDir)) {
    mkdir($rateLimitDir, 0700, true);
}

$clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateLimitFile = $rateLimitDir . '/' . md5($clientIp);
$maxRequests = 5;      // max submissions
$windowSeconds = 600;  // per 10-minute window

$attempts = [];
if (file_exists($rateLimitFile)) {
    $attempts = json_decode(file_get_contents($rateLimitFile), true) ?: [];
    // Purge entries outside the window
    $cutoff = time() - $windowSeconds;
    $attempts = array_values(array_filter($attempts, fn($t) => $t > $cutoff));
}

if (count($attempts) >= $maxRequests) {
    http_response_code(429);
    echo json_encode(['error' => 'Too many submissions. Please try again later.']);
    exit;
}

$attempts[] = time();
file_put_contents($rateLimitFile, json_encode($attempts), LOCK_EX);

// ── Parse JSON body ─────────────────────────────────────
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

// ── Input length caps ───────────────────────────────────
$maxLengths = [
    'name' => 255, 'business' => 255, 'state' => 100, 'city' => 255,
    'email' => 320, 'phone' => 30, 'agents' => 50, 'counties' => 500,
    'bondVol' => 100, 'practice' => 100, 'attorneys' => 50,
    'revenue' => 100, 'goal' => 100, 'type' => 10,
];
foreach ($maxLengths as $field => $max) {
    if (isset($input[$field]) && mb_strlen($input[$field]) > $max) {
        http_response_code(422);
        echo json_encode(['error' => "Field '{$field}' exceeds maximum length"]);
        exit;
    }
}

// ── Basic validation ────────────────────────────────────
$required = ['name', 'business', 'state', 'city', 'email'];
foreach ($required as $field) {
    if (empty(trim($input[$field] ?? ''))) {
        http_response_code(422);
        echo json_encode(['error' => "Missing required field: $field"]);
        exit;
    }
}

if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['error' => 'Invalid email address']);
    exit;
}

// Load config and PHPMailer
$config = require __DIR__ . '/config.php';
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Escape helper
function esc(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

// Build email body
$type = $input['type'] === 'law' ? 'Law Firm' : 'Bail Bondsman';
$timestamp = (new DateTime('now', new DateTimeZone('America/New_York')))->format('M j, Y g:i A T');

$body = "
<h2 style='color:#7c3aed;'>New Lead — {$type}</h2>
<table style='border-collapse:collapse; width:100%; max-width:560px; font-family:sans-serif;'>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666; width:160px;'>Name</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'><strong>" . esc($input['name']) . "</strong></td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Business</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['business']) . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Market</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['city']) . ", " . esc($input['state']) . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Email</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'><a href='mailto:" . esc($input['email']) . "'>" . esc($input['email']) . "</a></td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Phone</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['phone'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Type</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>{$type}</td></tr>";

// Type-specific fields
if ($input['type'] === 'bail') {
    $body .= "
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Agents/Staff</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['agents'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Counties Served</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['counties'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Monthly Bond Volume</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['bondVol'] ?? '—') . "</td></tr>";
} else {
    $body .= "
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Practice Area</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['practice'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Attorneys</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['attorneys'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Current Revenue</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['revenue'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Revenue Goal</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . esc($input['goal'] ?? '—') . "</td></tr>";
}

$body .= "
    <tr><td style='padding:8px 12px; color:#666;'>Submitted</td>
        <td style='padding:8px 12px;'>{$timestamp}</td></tr>
</table>
<br>
<p style='font-size:13px; color:#999;'>This lead was directed to book a call after submitting.</p>
";

// Send email
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = $config['smtp_host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $config['smtp_username'];
    $mail->Password   = $config['smtp_password'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $config['smtp_port'];

    $mail->setFrom($config['from_email'], $config['from_name']);
    $mail->addAddress($config['to_email']);
    $mail->addReplyTo($input['email'], $input['name']);

    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Subject = "New {$type} Lead: {$input['name']} - {$input['city']}, {$input['state']}";
    $mail->Body    = $body;

    $mail->send();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to send notification']);
}
