<?php
// ================================================================
//  GET    /api/calendar/events.php             — list all events
//  POST   /api/calendar/events.php             — create event
//  PUT    /api/calendar/events.php             — update event
//  DELETE /api/calendar/events.php?id=x        — delete event
//
//  POST/PUT body: { title, start_date, end_date?, color? }
//  PUT also needs: { id }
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
    $s = $db->prepare('SELECT * FROM calendar_events WHERE user_id = ? ORDER BY start_date ASC');
    $s->execute([$uid]);
    sendSuccess('Events loaded.', ['events' => $s->fetchAll()]);
}

if ($m === 'POST') {
    $b     = getBody();
    $title = clean($b['title'] ?? '');
    $start = $b['start_date'] ?? '';
    $end   = $b['end_date'] ?? null;
    $color = clean($b['color'] ?? '#6c63ff');
    if (!$title || !$start) sendError('title and start_date are required.');
    $db->prepare('INSERT INTO calendar_events (user_id, title, start_date, end_date, color) VALUES (?, ?, ?, ?, ?)')
       ->execute([$uid, $title, $start, $end, $color]);
    sendSuccess('Event created.', ['id' => (int)$db->lastInsertId()], 201);
}

if ($m === 'PUT') {
    $b     = getBody();
    $id    = (int)($b['id'] ?? 0);
    $title = clean($b['title'] ?? '');
    $start = $b['start_date'] ?? '';
    $end   = $b['end_date'] ?? null;
    $color = clean($b['color'] ?? '#6c63ff');
    if (!$id || !$title || !$start) sendError('id, title and start_date are required.');
    $s = $db->prepare('UPDATE calendar_events SET title=?, start_date=?, end_date=?, color=? WHERE id=? AND user_id=?');
    $s->execute([$title, $start, $end, $color, $id, $uid]);
    if ($s->rowCount() === 0) sendError('Event not found or not yours.', 404);
    sendSuccess('Event updated.');
}

if ($m === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) sendError('id parameter is required.');
    $s = $db->prepare('DELETE FROM calendar_events WHERE id = ? AND user_id = ?');
    $s->execute([$id, $uid]);
    if ($s->rowCount() === 0) sendError('Event not found.', 404);
    sendSuccess('Event deleted.');
}
sendError('Method not allowed.', 405);
