<?php
// ================================================================
//  GET    /api/rewards/store.php              — list rewards + balance
//  POST   /api/rewards/store.php              — add reward (parent only)
//  DELETE /api/rewards/store.php?id=x         — remove reward (parent only)
//  Body (POST): { name, icon?, points_cost }
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
$auth = requireAuth();
$uid  = $auth['user_id'];
$role = $auth['role'];
$db   = getDB();
$m    = $_SERVER['REQUEST_METHOD'];

if ($m === 'GET') {
    if ($role === 'parent') {
        $s = $db->prepare('SELECT * FROM rewards WHERE created_by = ? AND is_active = 1 ORDER BY points_cost ASC');
        $s->execute([$uid]);
    } else {
        $s = $db->prepare('SELECT r.*, u.fullname parent_name FROM rewards r
                           JOIN parent_child pc ON pc.parent_id = r.created_by
                           JOIN users u ON u.id = r.created_by
                           WHERE pc.child_id = ? AND r.is_active = 1 ORDER BY r.points_cost ASC');
        $s->execute([$uid]);
    }
    $bal = $db->prepare('SELECT points FROM users WHERE id = ?');
    $bal->execute([$uid]);
    sendSuccess('Rewards loaded.', ['rewards' => $s->fetchAll(), 'balance' => (int)$bal->fetchColumn()]);
}

if ($m === 'POST') {
    if ($role !== 'parent') sendError('Only parents can add rewards.', 403);
    $b    = getBody();
    $name = clean($b['name'] ?? '');
    $icon = clean($b['icon'] ?? '🎁');
    $cost = (int)($b['points_cost'] ?? 0);
    if (!$name)    sendError('Reward name is required.');
    if ($cost < 1) sendError('Points cost must be at least 1.');
    $db->prepare('INSERT INTO rewards (created_by, name, icon, points_cost) VALUES (?, ?, ?, ?)')->execute([$uid, $name, $icon, $cost]);
    sendSuccess('Reward added.', ['id' => (int)$db->lastInsertId()], 201);
}

if ($m === 'DELETE') {
    if ($role !== 'parent') sendError('Only parents can remove rewards.', 403);
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendError('id parameter is required.');
    $s = $db->prepare('UPDATE rewards SET is_active = 0 WHERE id = ? AND created_by = ?');
    $s->execute([$id, $uid]);
    if ($s->rowCount() === 0) sendError('Reward not found.', 404);
    sendSuccess('Reward removed.');
}
sendError('Method not allowed.', 405);
