<?php
// ================================================================
//  GET  /api/parents/messages.php?child_id=x   — conversation thread
//  POST /api/parents/messages.php
//  Body: { child_id, message }
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
$auth = requireAuth();
$uid  = $auth['user_id'];
$db   = getDB();
$m    = $_SERVER['REQUEST_METHOD'];

if ($m === 'GET') {
    $cid = (int)($_GET['child_id'] ?? 0);
    if (!$cid) sendError('child_id is required.');
    $s = $db->prepare('SELECT m.*, u.fullname sender_name FROM parent_messages m
                       JOIN users u ON u.id = m.sender_id
                       WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?)
                       ORDER BY m.sent_at ASC');
    $s->execute([$uid, $cid, $cid, $uid]);
    $db->prepare('UPDATE parent_messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?')->execute([$uid, $cid]);
    sendSuccess('Messages loaded.', ['messages' => $s->fetchAll()]);
}

if ($m === 'POST') {
    $b   = getBody();
    $rcv = (int)($b['child_id'] ?? 0);
    $msg = clean($b['message'] ?? '');
    if (!$rcv || !$msg) sendError('child_id and message are required.');
    $db->prepare('INSERT INTO parent_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)')->execute([$uid, $rcv, $msg]);
    sendSuccess('Message sent.', ['id' => (int)$db->lastInsertId()], 201);
}
sendError('Method not allowed.', 405);
