<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'studiq_db');
define('BASE_URL', 'http://localhost/studiq/studiq-backend');
define('JWT_SECRET', 'StudIQ@2026#SecretKey!XamppLocal');
define('JWT_EXPIRY', 86400);
define('MAIL_FROM', 'noreply@studiq.com');
define('MAIL_FROM_NAME', 'StudIQ Platform');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
    return $pdo;
}
```

---

## After Saving

Press **Ctrl + S** in VS Code, then open your browser and go to:
```
http://localhost/studiq/studiq-backend/api/auth/signup.php