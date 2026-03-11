<?php
// ================================================================
//  GET  /api/progress/tracking.php?view=daily|weekly|monthly
//  POST /api/progress/tracking.php
//  Body: { subject, score (0-100), logged_at? }
//  Logging awards points to the student automatically.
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
    $view = clean($_GET['view'] ?? 'daily');
    $sql  = match ($view) {
        'weekly'  => 'SELECT subject, ROUND(AVG(score),1) avg_score FROM progress WHERE user_id=? AND logged_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)  GROUP BY subject',
        'monthly' => 'SELECT subject, ROUND(AVG(score),1) avg_score FROM progress WHERE user_id=? AND logged_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY subject',
        default   => 'SELECT subject, ROUND(AVG(score),1) avg_score FROM progress WHERE user_id=? AND logged_at = CURDATE() GROUP BY subject',
    };
    $s = $db->prepare($sql); $s->execute([$uid]); $rows = $s->fetchAll();
    $overall = count($rows) ? round(array_sum(array_column($rows, 'avg_score')) / count($rows), 1) : 0;
    sendSuccess('Progress loaded.', ['view' => $view, 'overall' => $overall, 'subjects' => $rows]);
}

if ($m === 'POST') {
    $b    = getBody();
    $subj = clean($b['subject'] ?? '');
    $sc   = (float)($b['score'] ?? 0);
    $date = $b['logged_at'] ?? date('Y-m-d');
    if (!$subj)              sendError('Subject is required.');
    if ($sc < 0 || $sc > 100) sendError('Score must be between 0 and 100.');
    $db->prepare('INSERT INTO progress (user_id, subject, score, logged_at) VALUES (?, ?, ?, ?)')
       ->execute([$uid, $subj, $sc, $date]);
    $pts = min((int)$sc, 100);
    $db->prepare('UPDATE users SET points = points + ? WHERE id = ?')->execute([$pts, $uid]);
    sendSuccess("Progress logged! +$pts points earned.", ['points_earned' => $pts]);
}
sendError('Method not allowed.', 405);
