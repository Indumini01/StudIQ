<?php
// ================================================================
//  POST /api/user/upload_photo.php
//  Form-data key: photo  (jpg/png/gif/webp, max 2MB)
//  Returns: { photo_url }
// ================================================================
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../middleware/auth.php';
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') sendError('Method not allowed.', 405);
$auth = requireAuth();

if (empty($_FILES['photo'])) sendError('No file uploaded.');
$f       = $_FILES['photo'];
$allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

if (!in_array($f['type'], $allowed))  sendError('Only JPEG, PNG, GIF or WebP images are allowed.');
if ($f['size'] > 2 * 1024 * 1024)    sendError('Maximum file size is 2 MB.');
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

$ext  = pathinfo($f['name'], PATHINFO_EXTENSION);
$name = 'user_' . $auth['user_id'] . '_' . time() . '.' . strtolower($ext);
$dest = UPLOAD_DIR . $name;

if (!move_uploaded_file($f['tmp_name'], $dest)) sendError('Upload failed. Check server permissions.', 500);

$url = UPLOAD_URL . $name;
getDB()->prepare('UPDATE users SET profile_photo = ? WHERE id = ?')->execute([$url, $auth['user_id']]);
sendSuccess('Photo uploaded successfully.', ['photo_url' => $url]);
