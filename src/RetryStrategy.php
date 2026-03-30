<?php
/**
 * Exponential backoff strategy for retry delays.
 *
 * Attempt 1 → 30 seconds
 * Attempt 2 → 120 seconds (2 min)
 * Attempt 3 → 480 seconds (8 min)
 *
 * The idea: if SMTP is down, hammering it every second just
 * makes things worse. Give it increasingly longer breaks.
 * In a real system you might also add jitter to avoid
 * thundering herd problems when many jobs retry at once.
 */
class RetryStrategy
{
    private const BASE_DELAY = 30;  // seconds
    private const MULTIPLIER = 4;

    /**
     * Calculate delay before next retry attempt.
     * 
     * @param int $attemptNumber Which attempt just failed (1-indexed)
     * @return int Seconds to wait before retrying
     */
    public static function getDelay(int $attemptNumber): int
    {
        // exponential: 30, 120, 480, ...
        $delay = self::BASE_DELAY * pow(self::MULTIPLIER, $attemptNumber - 1);

        // Add a bit of randomness (jitter) — up to 10% of the delay
        // This prevents all retries from hitting the server at the exact same moment
        $jitter = rand(0, (int)($delay * 0.1));

        return $delay + $jitter;
    }
}
