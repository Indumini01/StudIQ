<?php
// ================================================================
//  GET    /api/progress/history.php?page=1&per_page=20
//  POST   /api/progress/history.php
//  Body:  { subject, duration_min, score?, status?, studied_at? }
//  DELETE /api/progress/history.php?id=x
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
    $pg  = max(1, (int)($_GET['page']     ?? 1));
    $pp  = min(50, max(1, (int)($_GET['per_page'] ?? 20)));
    $off = ($pg - 1) * $pp;

    $total = (int)$db->prepare('SELECT COUNT(*) FROM study_sessions WHERE user_id = ?')
                     ->execute([$uid]) ? $db->query('SELECT FOUND_ROWS()')->fetchColumn() : 0;
    $ct = $db->prepare('SELECT COUNT(*) FROM study_sessions WHERE user_id = ?');
    $ct->execute([$uid]); $total = (int)$ct->fetchColumn();

    $s = $db->prepare('SELECT * FROM study_sessions WHERE user_id = ? ORDER BY studied_at DESC, created_at DESC LIMIT ? OFFSET ?');
    $s->execute([$uid, $pp, $off]);
    sendSuccess('History loaded.', [
        'sessions'    => $s->fetchAll(),
        'total'       => $total,
        'page'        => $pg,
        'per_page'    => $pp,
        'total_pages' => (int)ceil($total / $pp),
    ]);
}

if ($m === 'POST') {
    $b      = getBody();
    $subj   = clean($b['subject'] ?? '');
    $dur    = (int)($b['duration_min'] ?? 0);
    $score  = isset($b['score']) ? (float)$b['score'] : null;
    $status = in_array($b['status'] ?? '', ['completed','in_progress','planned']) ? $b['status'] : 'completed';
    $date   = $b['studied_at'] ?? date('Y-m-d');
    if (!$subj) sendError('Subject is required.');
    $db->prepare('INSERT INTO study_sessions (user_id, subject, duration_min, score, status, studied_at) VALUES (?, ?, ?, ?, ?, ?)')
       ->execute([$uid, $subj, $dur, $score, $status, $date]);
    sendSuccess('Study session logged.', ['id' => (int)$db->lastInsertId()], 201);
}

if ($m === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendError('id parameter is required.');
    $s = $db->prepare('DELETE FROM study_sessions WHERE id = ? AND user_id = ?');
    $s->execute([$id, $uid]);
    if ($s->rowCount() === 0) sendError('Session not found.', 404);
    sendSuccess('Session deleted.');
}
sendError('Method not allowed.', 405);
