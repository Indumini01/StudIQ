<?php
// ================================================================
//  POST /api/auth/reset_request.php
//  Body: { email }
//  Generates a token and sends a reset email.
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed.', 405);

$b     = getBody();
$email = filter_var($b['email'] ?? '', FILTER_VALIDATE_EMAIL);
if (!$email) sendError('A valid email is required.');

$db = getDB();
$s  = $db->prepare('SELECT id FROM users WHERE email = ?');
$s->execute([$email]);
// Always return success to prevent email enumeration
if (!$s->fetch()) sendSuccess('If that email exists, a reset link has been sent.');

// Invalidate old tokens
$db->prepare('UPDATE password_resets SET used = 1 WHERE email = ?')->execute([$email]);

$token   = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', time() + 3600);
$db->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)')
   ->execute([$email, $token, $expires]);

$url = BASE_URL . '/api/auth/reset_password.php?token=' . $token;
mail(
    $email,
    'StudIQ — Reset Your Password',
    "Hello,\n\nClick the link below to reset your password:\n\n$url\n\nThis link expires in 1 hour.\n\nIgnore this email if you didn't request it.",
    'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>'
);

sendSuccess('If that email exists, a reset link has been sent.');
