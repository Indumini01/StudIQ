<?php
// ================================================================
//  GET  /api/weekly/plans.php   — list all plans for logged-in user
//  POST /api/weekly/plans.php   — create or update a weekly plan
//  Body: { week_label, week_start, week_end, days: [{day_name, goal_text, is_done}] }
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
    $ps = $db->prepare('SELECT * FROM weekly_plans WHERE user_id = ? ORDER BY week_start DESC');
    $ps->execute([$uid]);
    $result = [];
    foreach ($ps->fetchAll() as $plan) {
        $is = $db->prepare('SELECT * FROM weekly_plan_items WHERE plan_id = ?');
        $is->execute([$plan['id']]);
        $plan['days'] = $is->fetchAll();
        $result[]     = $plan;
    }
    sendSuccess('Plans loaded.', ['plans' => $result]);
}

if ($m === 'POST') {
    $b     = getBody();
    $label = clean($b['week_label'] ?? '');
    $ws    = $b['week_start'] ?? '';
    $we    = $b['week_end']   ?? '';
    $days  = $b['days'] ?? [];
    if (!$label || !$ws || !$we) sendError('week_label, week_start and week_end are required.');

    // Upsert: update if same week already exists, else insert
    $c = $db->prepare('SELECT id FROM weekly_plans WHERE user_id = ? AND week_start = ?');
    $c->execute([$uid, $ws]);
    $ex = $c->fetch();
    if ($ex) {
        $planId = $ex['id'];
        $db->prepare('UPDATE weekly_plans SET week_label=?, week_end=? WHERE id=?')->execute([$label, $we, $planId]);
        $db->prepare('DELETE FROM weekly_plan_items WHERE plan_id = ?')->execute([$planId]);
    } else {
        $db->prepare('INSERT INTO weekly_plans (user_id, week_label, week_start, week_end) VALUES (?, ?, ?, ?)')
           ->execute([$uid, $label, $ws, $we]);
        $planId = (int)$db->lastInsertId();
    }
    $ds = $db->prepare('INSERT INTO weekly_plan_items (plan_id, day_name, goal_text, is_done) VALUES (?, ?, ?, ?)');
    foreach ($days as $d)
        $ds->execute([$planId, clean($d['day_name'] ?? ''), clean($d['goal_text'] ?? ''), (int)($d['is_done'] ?? 0)]);

    sendSuccess('Weekly plan saved.', ['plan_id' => $planId]);
}
sendError('Method not allowed.', 405);
