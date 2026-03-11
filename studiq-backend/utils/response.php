<?php
function sendResponse(bool $ok, string $msg, array $data=[], int $code=200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success'=>$ok,'message'=>$msg,'data'=>$data]);
    exit;
}
function sendSuccess(string $m, array $d=[], int $c=200): never { sendResponse(true,$m,$d,$c); }
function sendError(string $m, int $c=400): never                { sendResponse(false,$m,[],$c); }
function setCORSHeaders(): void {
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization");
    if ($_SERVER['REQUEST_METHOD']==='OPTIONS') { http_response_code(200); exit; }
}
function getBody(): array { $d = json_decode(file_get_contents('php://input'), true); return is_array($d)?$d:[]; }
function clean(string $v): string { return htmlspecialchars(strip_tags(trim($v)),ENT_QUOTES,'UTF-8'); }