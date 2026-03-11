<?php
// ================================================================
//  GET /api/user/profile.php          — get logged-in user's profile
//  PUT /api/user/profile.php          — update name / email / password
//  Body (PUT): { fullname?, email?, new_password? }
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
$auth = requireAuth();
$db   = getDB();
$m    = $_SERVER['REQUEST_METHOD'];

if ($m === 'GET') {
    $s = $db->prepare('SELECT id, fullname, email, role, profile_photo, points, created_at FROM users WHERE id = ?');
    $s->execute([$auth['user_id']]);
    $user = $s->fetch();
    if (!$user) sendError('User not found.', 404);
    sendSuccess('Profile loaded.', ['user' => $user]);
}

if ($m === 'PUT') {
    $b       = getBody();
    $name    = clean($b['fullname'] ?? '');
    $email   = filter_var($b['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $newPwd  = $b['new_password'] ?? '';
    $fields  = []; $params = [];

    if ($name) { $fields[] = 'fullname = ?'; $params[] = $name; }
    if ($email) {
        $c = $db->prepare('SELECT id FROM users WHERE email = ? AND id != ?');
        $c->execute([$email, $auth['user_id']]);
        if ($c->fetch()) sendError('That email is already in use by another account.');
        $fields[] = 'email = ?'; $params[] = $email;
    }
    if ($newPwd) {
        if (strlen($newPwd) < 6) sendError('New password must be at least 6 characters.');
        $fields[] = 'password = ?'; $params[] = password_hash($newPwd, PASSWORD_BCRYPT);
    }
    if (empty($fields)) sendError('Nothing to update.');
    $params[] = $auth['user_id'];
    $db->prepare('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
    sendSuccess('Profile updated successfully.');
}
sendError('Method not allowed.', 405);
