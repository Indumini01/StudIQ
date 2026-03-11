<?php
// ================================================================
//  GET /api/parents/overview.php?child_id=x
//  Returns a full dashboard summary of the child for the parent.
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
$auth = requireParent();
$pid  = $auth['user_id'];
$cid  = (int)($_GET['child_id'] ?? 0);
if (!$cid) sendError('child_id parameter is required.');
$db = getDB();

// Verify parent-child link
$lk = $db->prepare('SELECT id FROM parent_child WHERE parent_id = ? AND child_id = ?');
$lk->execute([$pid, $cid]);
if (!$lk->fetch()) sendError('Access denied.', 403);

// Child info
$ci = $db->prepare('SELECT id, fullname, email, points, profile_photo FROM users WHERE id = ?');
$ci->execute([$cid]); $child = $ci->fetch();

// Hours studied this week
$hs = $db->prepare('SELECT ROUND(SUM(duration_min)/60, 1) h FROM study_sessions WHERE user_id = ? AND studied_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
$hs->execute([$cid]); $hours = (float)($hs->fetchColumn() ?: 0);

// Completion rate this week
$cs = $db->prepare("SELECT COUNT(*) total, SUM(status='completed') done FROM study_sessions WHERE user_id = ? AND studied_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$cs->execute([$cid]); $comp = $cs->fetch();
$rate = $comp['total'] > 0 ? round($comp['done'] / $comp['total'] * 100) : 0;

// Subject mastery (30-day avg)
$ms = $db->prepare('SELECT subject, ROUND(AVG(score),1) mastery FROM progress WHERE user_id = ? AND logged_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY subject ORDER BY mastery DESC');
$ms->execute([$cid]);

sendSuccess('Overview loaded.', [
    'child'            => $child,
    'total_hours_week' => $hours,
    'completion_rate'  => $rate,
    'subject_mastery'  => $ms->fetchAll(),
]);
