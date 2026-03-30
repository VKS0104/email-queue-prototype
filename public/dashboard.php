<?php

require_once __DIR__ . '/../src/EmailQueue.php';
require_once __DIR__ . '/../src/RetryStrategy.php';

$queue = new EmailQueue();
$stats = $queue->getStats();
$jobs = $queue->getRecentJobs(50);

$statusColors = [
    'pending'    => '#f59e0b',
    'processing' => '#3b82f6',
    'sent'       => '#10b981',
    'failed'     => '#ef4444',
    'retrying'   => '#8b5cf6',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Email Queue Dashboard</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f3f4f6;
            color: #1f2937;
            padding: 2rem;
        }
        h1 {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: #111827;
        }
        .stats {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        .stat-card {
            background: #fff;
            border-radius: 8px;
            padding: 1rem 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            min-width: 120px;
        }
        .stat-card .label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7280;
        }
        .stat-card .value {
            font-size: 1.75rem;
            font-weight: 700;
            margin-top: 0.25rem;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th {
            background: #f9fafb;
            text-align: left;
            padding: 0.75rem 1rem;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #6b7280;
            border-bottom: 1px solid #e5e7eb;
        }
        td {
            padding: 0.75rem 1rem;
            border-bottom: 1px solid #f3f4f6;
            font-size: 0.875rem;
        }
        tr:hover { background: #f9fafb; }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            color: #fff;
        }
        .error-text {
            color: #ef4444;
            font-size: 0.75rem;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .refresh-note {
            margin-top: 1rem;
            font-size: 0.8rem;
            color: #9ca3af;
        }
    </style>
</head>
<body>
    <h1>📬 Email Queue Dashboard</h1>

    <div class="stats">
        <?php foreach (['pending', 'processing', 'retrying', 'sent', 'failed'] as $status): ?>
            <div class="stat-card">
                <div class="label"><?= ucfirst($status) ?></div>
                <div class="value" style="color: <?= $statusColors[$status] ?>">
                    <?= $stats[$status] ?? 0 ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>To</th>
                <th>Subject</th>
                <th>Status</th>
                <th>Attempts</th>
                <th>Error</th>
                <th>Created</th>
                <th>Sent</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($jobs)): ?>
                <tr><td colspan="8" style="text-align:center;color:#9ca3af;padding:2rem;">No emails in queue yet.</td></tr>
            <?php else: ?>
                <?php foreach ($jobs as $job): ?>
                <tr>
                    <td>#<?= $job['id'] ?></td>
                    <td><?= htmlspecialchars($job['to_address']) ?></td>
                    <td><?= htmlspecialchars($job['subject']) ?></td>
                    <td>
                        <span class="status-badge" style="background:<?= $statusColors[$job['status']] ?? '#6b7280' ?>">
                            <?= $job['status'] ?>
                        </span>
                    </td>
                    <td><?= $job['attempts'] ?>/<?= $job['max_attempts'] ?></td>
                    <td>
                        <?php if ($job['last_error']): ?>
                            <span class="error-text" title="<?= htmlspecialchars($job['last_error']) ?>">
                                <?= htmlspecialchars($job['last_error']) ?>
                            </span>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td><?= $job['created_at'] ?></td>
                    <td><?= $job['sent_at'] ?? '—' ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <p class="refresh-note">Refresh the page to see updated status. Auto-refresh not implemented for simplicity.</p>
</body>
</html>
