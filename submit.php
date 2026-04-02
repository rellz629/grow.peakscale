<?php
header('Content-Type: application/json');

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Parse JSON body
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid request']);
    exit;
}

// Basic validation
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

// Build email body
$type = $input['type'] === 'law' ? 'Law Firm' : 'Bail Bondsman';
$timestamp = date('M j, Y g:i A T');

$body = "
<h2 style='color:#7c3aed;'>New Lead — {$type}</h2>
<table style='border-collapse:collapse; width:100%; max-width:560px; font-family:sans-serif;'>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666; width:160px;'>Name</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'><strong>" . htmlspecialchars($input['name']) . "</strong></td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Business</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['business']) . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Market</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['city']) . ", " . htmlspecialchars($input['state']) . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Email</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'><a href='mailto:" . htmlspecialchars($input['email']) . "'>" . htmlspecialchars($input['email']) . "</a></td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Phone</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['phone'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Type</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>{$type}</td></tr>";

// Type-specific fields
if ($input['type'] === 'bail') {
    $body .= "
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Agents/Staff</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['agents'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Counties Served</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['counties'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Monthly Bond Volume</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['bondVol'] ?? '—') . "</td></tr>";
} else {
    $body .= "
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Practice Area</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['practice'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Attorneys</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['attorneys'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Current Revenue</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['revenue'] ?? '—') . "</td></tr>
    <tr><td style='padding:8px 12px; border-bottom:1px solid #eee; color:#666;'>Revenue Goal</td>
        <td style='padding:8px 12px; border-bottom:1px solid #eee;'>" . htmlspecialchars($input['goal'] ?? '—') . "</td></tr>";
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
    $mail->Subject = "New {$type} Lead: " . htmlspecialchars($input['name']) . " — " . htmlspecialchars($input['city']) . ", " . htmlspecialchars($input['state']);
    $mail->Body    = $body;

    $mail->send();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to send notification']);
}
