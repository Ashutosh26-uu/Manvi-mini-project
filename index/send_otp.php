<?php
// ============================================================
// api/send_otp.php  —  POST  { email, phone }
// Returns OTP in response for demo (in production: send email/SMS)
// ============================================================
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonError('Method not allowed', 405);

$body  = getBody();
$email = trim($body['email'] ?? '');
$phone = trim($body['phone'] ?? '');

if (!$email && !$phone) {
    jsonError('Email or phone is required');
}

// Generate 6-digit OTP
$otp     = str_pad((string)random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
$expires = date('Y-m-d H:i:s', time() + 600); // valid 10 minutes

$db = getDB();

// If email given, check whether this email already exists (just for storing OTP temporarily)
// We store OTP keyed by email in a temp manner using a placeholder user_id "otp_<email>"
// Simpler: store OTP in sessions-like temp table isn't worth it for demo.
// We return OTP in response so front-end stores it (demo mode).

// In production you'd send via SMTP / SMS gateway here.
// For demo, we just return it:

jsonSuccess([
    'otp'        => $otp,
    'expires_in' => 600,
    'note'       => 'In production this OTP would be sent to your email/phone. Shown here for demo only.',
], 'OTP generated successfully');