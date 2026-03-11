<?php
// ================================================================
//  GET  /api/auth/reset_password.php?token=xxx  — validate token
//  POST /api/auth/reset_password.php
//  Body: { token, new_password }
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $t = clean($_GET['token'] ?? '');
    $s = $db->prepare('SELECT id FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()');
    $s->execute([$t]);
    if (!$s->fetch()) sendError('Invalid or expired reset link.', 400);
    sendSuccess('Token is valid.', ['token' => $t]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b   = getBody();
    $t   = clean($b['token'] ?? '');
    $pwd = $b['new_password'] ?? '';
    if (!$t)              sendError('Token is required.');
    if (strlen($pwd) < 6) sendError('Password must be at least 6 characters.');

    $s = $db->prepare('SELECT * FROM password_resets WHERE token = ? AND used = 0 AND expires_at > NOW()');
    $s->execute([$t]);
    $reset = $s->fetch();
    if (!$reset) sendError('Invalid or expired reset link.');

    $db->prepare('UPDATE users SET password = ? WHERE email = ?')
       ->execute([password_hash($pwd, PASSWORD_BCRYPT), $reset['email']]);
    $db->prepare('UPDATE password_resets SET used = 1 WHERE token = ?')->execute([$t]);
    sendSuccess('Password updated successfully. You can now log in.');
}
sendError('Method not allowed.', 405);
