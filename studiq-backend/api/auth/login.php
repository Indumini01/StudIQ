<?php
// ================================================================
//  POST /api/auth/login.php
//  Body: { email, password }
//  Returns: { token, user }
//  Store token in localStorage; send as: Authorization: Bearer <token>
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/JWT.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed.', 405);

$b        = getBody();
$email    = filter_var($b['email'] ?? '', FILTER_VALIDATE_EMAIL);
$password = $b['password'] ?? '';
if (!$email || !$password) sendError('Email and password are required.');

$db   = getDB();
$stmt = $db->prepare('SELECT id, fullname, email, password, role, profile_photo, points FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    sendError('Invalid email or password.', 401);
}

$token = JWT::generate([
    'user_id'  => $user['id'],
    'email'    => $user['email'],
    'role'     => $user['role'],
    'fullname' => $user['fullname'],
]);

unset($user['password']);
sendSuccess('Login successful.', ['token' => $token, 'user' => $user]);
