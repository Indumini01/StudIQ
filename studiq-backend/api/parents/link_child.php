<?php
// ================================================================
//  GET  /api/parents/link_child.php             — list linked children
//  POST /api/parents/link_child.php
//  Body: { child_email }
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
$auth = requireParent();
$uid  = $auth['user_id'];
$db   = getDB();
$m    = $_SERVER['REQUEST_METHOD'];

if ($m === 'GET') {
    $s = $db->prepare('SELECT u.id, u.fullname, u.email, u.points, u.profile_photo
                       FROM parent_child pc JOIN users u ON u.id = pc.child_id
                       WHERE pc.parent_id = ?');
    $s->execute([$uid]);
    sendSuccess('Children loaded.', ['children' => $s->fetchAll()]);
}

if ($m === 'POST') {
    $b     = getBody();
    $email = filter_var($b['child_email'] ?? '', FILTER_VALIDATE_EMAIL);
    if (!$email) sendError('A valid child email address is required.');

    $c = $db->prepare('SELECT id, role FROM users WHERE email = ?');
    $c->execute([$email]); $child = $c->fetch();

    if (!$child)                       sendError('No student found with that email address.');
    if ($child['role'] !== 'student')  sendError('That account is not a student account.');
    if ($child['id'] === $uid)         sendError('You cannot link your own account.');

    try {
        $db->prepare('INSERT INTO parent_child (parent_id, child_id) VALUES (?, ?)')->execute([$uid, $child['id']]);
        sendSuccess('Child linked successfully.', ['child_id' => $child['id']], 201);
    } catch (PDOException) {
        sendError('This child is already linked to your account.');
    }
}
sendError('Method not allowed.', 405);
