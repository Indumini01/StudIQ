<?php
// ================================================================
//  POST /api/auth/signup.php
//  Body: { fullname, email, password, role }
//  role: "student" | "parent"
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed.', 405);

$b        = getBody();
$fullname = clean($b['fullname'] ?? '');
$email    = filter_var($b['email'] ?? '', FILTER_VALIDATE_EMAIL);
$password = $b['password'] ?? '';
$role     = in_array($b['role'] ?? '', ['student', 'parent']) ? $b['role'] : 'student';

if (!$fullname)           sendError('Full name is required.');
if (!$email)              sendError('A valid email address is required.');
if (strlen($password) < 6) sendError('Password must be at least 6 characters.');

$db = getDB();
$s  = $db->prepare('SELECT id FROM users WHERE email = ?');
$s->execute([$email]);
if ($s->fetch()) sendError('This email is already registered.');

$hash = password_hash($password, PASSWORD_BCRYPT);
$db->prepare('INSERT INTO users (fullname, email, password, role) VALUES (?, ?, ?, ?)')
   ->execute([$fullname, $email, $hash, $role]);
$uid = (int)$db->lastInsertId();

// Default privacy row
$db->prepare('INSERT INTO privacy_settings (user_id) VALUES (?)')->execute([$uid]);

// Default rewards for new parents
if ($role === 'parent') {
    $rs = $db->prepare('INSERT INTO rewards (created_by, name, icon, points_cost) VALUES (?, ?, ?, ?)');
    foreach ([['Pizza Night','🍕',500],['1hr Gaming','🎮',200],['Movie Trip','🎬',850]] as $r)
        $rs->execute([$uid, ...$r]);
}

sendSuccess('Account created! You can now log in.', ['user_id' => $uid], 201);
