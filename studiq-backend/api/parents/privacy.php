<?php
// ================================================================
//  GET /api/parents/privacy.php         — load privacy settings
//  PUT /api/parents/privacy.php
//  Body: { website_blocker, data_sharing_private, weekly_email_reports }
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
    $s = $db->prepare('SELECT * FROM privacy_settings WHERE user_id = ?');
    $s->execute([$uid]); $cfg = $s->fetch();
    if (!$cfg) {
        $db->prepare('INSERT INTO privacy_settings (user_id) VALUES (?)')->execute([$uid]);
        $s->execute([$uid]); $cfg = $s->fetch();
    }
    sendSuccess('Settings loaded.', ['settings' => $cfg]);
}

if ($m === 'PUT') {
    $b  = getBody();
    $bl = (int)(bool)($b['website_blocker']      ?? 1);
    $pr = (int)(bool)($b['data_sharing_private']  ?? 1);
    $wr = (int)(bool)($b['weekly_email_reports']  ?? 0);
    $db->prepare('INSERT INTO privacy_settings (user_id, website_blocker, data_sharing_private, weekly_email_reports)
                  VALUES (?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE website_blocker=?, data_sharing_private=?, weekly_email_reports=?')
       ->execute([$uid, $bl, $pr, $wr, $bl, $pr, $wr]);
    sendSuccess('Privacy settings saved.');
}
sendError('Method not allowed.', 405);
