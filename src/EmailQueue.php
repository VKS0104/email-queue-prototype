<?php
require_once __DIR__ . '/../config/database.php';

/**
 * Handles the email queue: adding jobs, fetching pending ones,
 * updating status after send attempts.
 */
class EmailQueue
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Add an email to the queue.
     * 
     * The idempotency_key prevents duplicate sends if the same request
     * hits the API twice (e.g. user double-clicks). If the key already
     * exists, we just return the existing job ID instead of creating a dupe.
     */
    public function enqueue(
        string $toAddress,
        string $subject,
        string $bodyHtml,
        ?string $toName = null,
        ?string $bodyText = null,
        ?string $idempotencyKey = null
    ): int {
        // Check for duplicate if idempotency key provided
        if ($idempotencyKey) {
            $stmt = $this->db->prepare(
                'SELECT id FROM email_jobs WHERE idempotency_key = ?'
            );
            $stmt->execute([$idempotencyKey]);
            $existing = $stmt->fetch();

            if ($existing) {
                return (int) $existing['id'];
            }
        }

        $stmt = $this->db->prepare(
            'INSERT INTO email_jobs (to_address, to_name, subject, body_html, body_text, idempotency_key, status)
             VALUES (?, ?, ?, ?, ?, ?, "pending")'
        );
        $stmt->execute([$toAddress, $toName, $subject, $bodyHtml, $bodyText, $idempotencyKey]);

        $jobId = (int) $this->db->lastInsertId();
        $this->log($jobId, 'enqueued', "Email queued for {$toAddress}");

        return $jobId;
    }

    /**
     * Fetch emails that are ready to be processed.
     * 
     * "Ready" means: status is pending, OR status is retrying and
     * the backoff period has elapsed (next_retry_at <= now).
     */
    public function fetchPending(int $limit = 10): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM email_jobs
             WHERE (status = "pending")
                OR (status = "retrying" AND next_retry_at <= NOW())
             ORDER BY created_at ASC
             LIMIT ?'
        );
        $stmt->execute([$limit]);

        return $stmt->fetchAll();
    }

    /**
     * Mark a job as currently being processed.
     * This prevents another worker instance from picking it up.
     */
    public function markProcessing(int $jobId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE email_jobs SET status = "processing", updated_at = NOW() WHERE id = ?'
        );
        $stmt->execute([$jobId]);
        $this->log($jobId, 'processing', 'Worker picked up job');
    }

    /**
     * Mark a job as successfully sent.
     */
    public function markSent(int $jobId): void
    {
        $stmt = $this->db->prepare(
            'UPDATE email_jobs
             SET status = "sent", sent_at = NOW(), updated_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([$jobId]);
        $this->log($jobId, 'sent', 'Email delivered successfully');
    }

    /**
     * Handle a failed send attempt.
     * 
     * If we haven't exceeded max_attempts, schedule a retry with
     * exponential backoff. Otherwise, mark it as permanently failed.
     */
    public function markFailed(int $jobId, string $error, int $currentAttempt, int $maxAttempts): void
    {
        if ($currentAttempt < $maxAttempts) {
            $retryDelay = RetryStrategy::getDelay($currentAttempt);
            $nextRetry = date('Y-m-d H:i:s', time() + $retryDelay);

            $stmt = $this->db->prepare(
                'UPDATE email_jobs
                 SET status = "retrying", attempts = ?, last_error = ?,
                     next_retry_at = ?, updated_at = NOW()
                 WHERE id = ?'
            );
            $stmt->execute([$currentAttempt, $error, $nextRetry, $jobId]);
            $this->log($jobId, 'retry_scheduled',
                "Attempt {$currentAttempt}/{$maxAttempts} failed. Next retry at {$nextRetry}. Error: {$error}"
            );
        } else {
            $stmt = $this->db->prepare(
                'UPDATE email_jobs
                 SET status = "failed", attempts = ?, last_error = ?, updated_at = NOW()
                 WHERE id = ?'
            );
            $stmt->execute([$currentAttempt, $error, $jobId]);
            $this->log($jobId, 'failed',
                "Permanently failed after {$maxAttempts} attempts. Last error: {$error}"
            );
        }
    }

    /**
     * Get stats for the dashboard.
     */
    public function getStats(): array
    {
        $stmt = $this->db->query(
            'SELECT status, COUNT(*) as count FROM email_jobs GROUP BY status'
        );
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[$row['status']] = (int) $row['count'];
        }
        return $result;
    }

    /**
     * Get recent jobs for the dashboard table.
     */
    public function getRecentJobs(int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, to_address, subject, status, attempts, max_attempts,
                    last_error, created_at, sent_at
             FROM email_jobs
             ORDER BY created_at DESC
             LIMIT ?'
        );
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Append to the audit log.
     */
    private function log(int $jobId, string $event, string $detail): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO email_logs (job_id, event, detail) VALUES (?, ?, ?)'
        );
        $stmt->execute([$jobId, $event, $detail]);
    }
}
