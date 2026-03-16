<?php
// ================================================================
//  StudIQ Chatbot API — Groq Integration
//  Handles AI responses securely from backend
// ================================================================

error_reporting(0);
ini_set('display_errors', '0');

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Get request data
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!$data || !isset($data['message'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Missing message field'
    ]);
    exit;
}

$userMessage = $data['message'];
$conversationHistory = $data['history'] ?? [];

// Groq API Configuration
$GROQ_API_KEY = getenv('GROQ_API_KEY');
$GROQ_API_URL = 'https://api.groq.com/openai/v1/chat/completions';

if (!$GROQ_API_KEY) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Missing GROQ_API_KEY environment variable'
    ]);
    exit;
}

// Build messages array
$messages = [
    [
        'role' => 'system',
        'content' => 'You are StudIQ Assistant, a helpful study buddy for students. Help with study questions, explain concepts, and encourage learning. Be friendly and supportive.'
    ]
];

// Add conversation history
foreach ($conversationHistory as $msg) {
    $messages[] = [
        'role' => $msg['role'] ?? 'user',
        'content' => $msg['content'] ?? ''
    ];
}

// Add user message
$messages[] = [
    'role' => 'user',
    'content' => $userMessage
];

// Prepare request to Groq
$postData = json_encode([
    'model' => 'llama-3.1-8b-instant',
    'messages' => $messages,
    'max_tokens' => 1024,
    'temperature' => 0.7
]);

// Initialize cURL request
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $GROQ_API_URL);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . $GROQ_API_KEY,
    'Content-Type: application/json',
    'User-Agent: StudIQ-PHP-Client'
]);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);
curl_close($ch);

// Handle cURL errors
if ($curlError) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Network error: ' . $curlError
    ]);
    exit;
}

// Handle HTTP errors
if ($httpCode !== 200) {
    http_response_code($httpCode);
    echo json_encode([
        'success' => false,
        'message' => 'Groq API error ' . $httpCode,
        'details' => substr($response, 0, 500)
    ]);
    exit;
}

// Parse response
$apiResponse = json_decode($response, true);

if (!$apiResponse) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON response from Groq',
        'raw_response' => substr($response, 0, 200)
    ]);
    exit;
}

if (!isset($apiResponse['choices'][0]['message']['content'])) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Invalid API response structure',
        'response' => $apiResponse
    ]);
    exit;
}

// Return success
http_response_code(200);
echo json_encode([
    'success' => true,
    'reply' => $apiResponse['choices'][0]['message']['content'],
    'usage' => $apiResponse['usage'] ?? null
]);
?>
