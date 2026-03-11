<?php
// ================================================================
//  POST /api/auth/logout.php
//  JWT is stateless — just delete the token on the client side.
// ================================================================
require_once __DIR__ . '/../../utils/response.php';
setCORSHeaders();
sendSuccess('Logged out successfully. See you soon!');
