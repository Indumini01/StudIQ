<?php
// ================================================================
//  GET  /api/rewards/redeem.php             — redemption history
//  POST /api/rewards/redeem.php
//  Body: { reward_id }
//  Deducts points atomically using a DB transaction.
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
    $s = $db->prepare('SELECT rr.*, r.name, r.icon, r.points_cost FROM reward_redemptions rr
                       JOIN rewards r ON r.id = rr.reward_id
                       WHERE rr.student_id = ? ORDER BY rr.redeemed_at DESC');
    $s->execute([$uid]);
    sendSuccess('Redemption history loaded.', ['redemptions' => $s->fetchAll()]);
}

if ($m === 'POST') {
    $b   = getBody();
    $rid = (int)($b['reward_id'] ?? 0);
    if (!$rid) sendError('reward_id is required.');

    $db->beginTransaction();
    try {
        // Lock user row to prevent race conditions
        $us = $db->prepare('SELECT points FROM users WHERE id = ? FOR UPDATE');
        $us->execute([$uid]); $balance = (int)$us->fetchColumn();

        $rs = $db->prepare('SELECT * FROM rewards WHERE id = ? AND is_active = 1');
        $rs->execute([$rid]); $reward = $rs->fetch();

        if (!$reward)                          { $db->rollBack(); sendError('Reward not found.', 404); }
        if ($balance < $reward['points_cost']) { $db->rollBack(); sendError("Not enough points. Need {$reward['points_cost']}, you have $balance."); }

        $db->prepare('UPDATE users SET points = points - ? WHERE id = ?')->execute([$reward['points_cost'], $uid]);
        $db->prepare('INSERT INTO reward_redemptions (reward_id, student_id) VALUES (?, ?)')->execute([$rid, $uid]);
        $db->commit();

        $newBal = $balance - $reward['points_cost'];
        sendSuccess("'{$reward['name']}' redeemed! Well done! 🎉", ['new_balance' => $newBal]);
    } catch (Exception $e) {
        $db->rollBack();
        sendError('Redemption failed. Please try again.', 500);
    }
}
sendError('Method not allowed.', 405);
