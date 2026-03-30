<?php
/**
 * Background worker: polls the email_jobs table and processes pending emails.
 * 
 * Run this from the command line:
 *   php worker/process_queue.php
 * 
 * In production, you'd run this under supervisord or systemd so it
 * restarts automatically if it crashes.
 */

require_once __DIR__ . '/../src/EmailQueue.php';
require_once __DIR__ . '/../src/EmailSender.php';
require_once __DIR__ . '/../src/RetryStrategy.php';

$config = require __DIR__ . '/../config/config.php';
$pollInterval = $config['worker']['poll_interval'];
$batchSize = $config['worker']['batch_size'];

$queue = new EmailQueue();
$sender = new EmailSender();

echo "[" . date('Y-m-d H:i:s') . "] Email worker started. Polling every {$pollInterval}s...\n";

// Main loop
while (true) {
    $jobs = $queue->fetchPending($batchSize);

    if (empty($jobs)) {
        // Nothing to do — sleep and check again
        sleep($pollInterval);
        continue;
    }

    echo "[" . date('Y-m-d H:i:s') . "] Found " . count($jobs) . " job(s) to process.\n";

    foreach ($jobs as $job) {
        $jobId = (int) $job['id'];
        $attempt = (int) $job['attempts'] + 1;
        $maxAttempts = (int) $job['max_attempts'];

        echo "  Processing job #{$jobId} (attempt {$attempt}/{$maxAttempts})... ";

        $queue->markProcessing($jobId);

        try {
            $sender->send(
                $job['to_address'],
                $job['to_name'],
                $job['subject'],
                $job['body_html'],
                $job['body_text']
            );
            $queue->markSent($jobId);
            echo "SENT\n";
        } catch (\Throwable $e) {
            $errorMsg = $e->getMessage();
            $queue->markFailed($jobId, $errorMsg, $attempt, $maxAttempts);

            if ($attempt < $maxAttempts) {
                $delay = RetryStrategy::getDelay($attempt);
                echo "FAILED (will retry in {$delay}s)\n";
            } else {
                echo "PERMANENTLY FAILED\n";
            }

            // Log to stderr for process supervisors to pick up
            error_log("[EmailWorker] Job #{$jobId} failed: {$errorMsg}");
        }
    }

    // Small pause between batches to avoid tight-looping
    usleep(500000); // 0.5s
}
