<?php
require_once __DIR__.'/../utils/JWT.php';
require_once __DIR__.'/../utils/response.php';
function requireAuth(): array {
    $h=$_SERVER['HTTP_AUTHORIZATION']??'';
    if(!str_starts_with($h,'Bearer ')) sendError('Unauthorised.',401);
    $p=JWT::validate(substr($h,7));
    if(!$p) sendError('Token expired.',401);
    return $p;
}
function requireParent(): array {
    $p=requireAuth();
    if(($p['role']??'')!=='parent') sendError('Parents only.',403);
    return $p;
}