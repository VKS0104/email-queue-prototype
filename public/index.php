<?php
/**
 * API endpoint: enqueue an email.
 * 
 * POST /index.php
 * Content-Type: application/json
 * 
 * {
 *   "to": "user@example.com",
 *   "to_name": "John Doe",
 *   "subject": "Welcome to CDLI",
 *   "body_html": "<h1>Hello</h1><p>Welcome aboard.</p>",
 *   "body_text": "Hello, welcome aboard.",
 *   "idempotency_key": "welcome_user_42"
 * }
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../src/EmailQueue.php';
require_once __DIR__ . '/../src/RetryStrategy.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed. Use POST.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Basic validation
$required = ['to', 'subject', 'body_html'];
$missing = [];
foreach ($required as $field) {
    if (empty($input[$field])) {
        $missing[] = $field;
    }
}

if (!empty($missing)) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Missing required fields',
        'fields' => $missing,
    ]);
    exit;
}

// Validate email format
if (!filter_var($input['to'], FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid email address']);
    exit;
}

try {
    $queue = new EmailQueue();
    $jobId = $queue->enqueue(
        $input['to'],
        $input['subject'],
        $input['body_html'],
        $input['to_name'] ?? null,
        $input['body_text'] ?? null,
        $input['idempotency_key'] ?? null
    );

    http_response_code(202); // Accepted (queued, not sent yet)
    echo json_encode([
        'status' => 'queued',
        'job_id' => $jobId,
        'message' => 'Email has been queued for delivery.',
    ]);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to enqueue email',
        'detail' => $e->getMessage(),
    ]);
}
