<?php
// ========================
// CONNECTION MONITORING TOOL
// ========================
// Access via: http://yoursite.com/api/connection-monitor.php
// Shows real-time connection stats and hourly usage logs

header('Content-Type: application/json');

// Define log file paths - relative to api directory
define('LOG_DIR', __DIR__ . '/../logs');
define('CONNECTIONS_LOG', LOG_DIR . '/connections.log');
define('HOURLY_STATS', LOG_DIR . '/hourly_stats.json');

// Ensure log directory exists
if (!is_dir(LOG_DIR)) {
    mkdir(LOG_DIR, 0755, true);
}

// Get action from query parameter
$action = $_GET['action'] ?? 'stats';

switch ($action) {
    case 'stats':
        getStats();
        break;
    case 'logs':
        getLogs();
        break;
    case 'reset':
        resetStats();
        break;
    case 'export':
        exportData();
        break;
    default:
        sendJSON(['error' => 'Unknown action. Use: stats, logs, reset, or export']);
}

function getStats() {
    if (!file_exists(HOURLY_STATS)) {
        sendJSON([
            'status' => 'No data yet',
            'total_connections_today' => 0,
            'hourly_breakdown' => []
        ]);
        return;
    }

    // Read with file locking to prevent reading partial writes
    $fp = fopen(HOURLY_STATS, 'r');
    $stats = [];
    if ($fp) {
        flock($fp, LOCK_SH);
        $content = fread($fp, filesize(HOURLY_STATS));
        flock($fp, LOCK_UN);
        fclose($fp);
        $stats = json_decode($content, true) ?: [];
    }
    
    $currentHour = date('Y-m-d H:00:00');
    $hourlyUsage = [];
    $totalConnections = 0;

    // Calculate hourly breakdown for last 24 hours
    for ($i = 23; $i >= 0; $i--) {
        $hour = date('Y-m-d H:00:00', strtotime("-$i hours"));
        $count = $stats[$hour] ?? 0;
        $hourlyUsage[] = [
            'hour' => $hour,
            'connections' => $count,
            'percentage_of_limit' => round(($count / 500) * 100, 2) . '%'
        ];
        $totalConnections += $count;
    }

    $avgPerHour = $totalConnections > 0 ? round($totalConnections / 24, 2) : 0;
    $hourlyConnections = array_column($hourlyUsage, 'connections');
    $maxPerHour = count($hourlyConnections) > 0 ? max($hourlyConnections) : 0;
    $currentHourUsage = $stats[$currentHour] ?? 0;

    sendJSON([
        'status' => 'success',
        'summary' => [
            'total_connections_today' => $totalConnections,
            'average_per_hour' => $avgPerHour,
            'max_in_single_hour' => $maxPerHour,
            'current_hour_connections' => $currentHourUsage,
            'current_hour' => $currentHour,
            'limit_per_hour' => 500,
            'limit_status' => $currentHourUsage >= 500 ? '⚠️ AT LIMIT' : '✅ SAFE (' . round(((500 - $currentHourUsage) / 500) * 100, 2) . '% available)'
        ],
        'hourly_breakdown' => $hourlyUsage
    ]);
}

function getLogs($limit = 100) {
    if (!file_exists(CONNECTIONS_LOG)) {
        sendJSON([
            'status' => 'No logs yet',
            'entries' => []
        ]);
        return;
    }

    $logs = file(CONNECTIONS_LOG, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $logs = array_reverse($logs); // Most recent first
    $logs = array_slice($logs, 0, $limit);

    $parsed = [];
    foreach ($logs as $log) {
        $entry = @json_decode($log, true);
        if ($entry) {
            $parsed[] = $entry;
        }
    }

    sendJSON([
        'status' => 'success',
        'total_entries' => count(file(CONNECTIONS_LOG, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)),
        'showing_last' => count($parsed),
        'logs' => $parsed
    ]);
}

function resetStats() {
    if (!isset($_GET['confirm']) || $_GET['confirm'] !== 'yes') {
        sendJSON(['error' => 'Add ?confirm=yes to reset stats']);
        return;
    }

    @unlink(HOURLY_STATS);
    @unlink(CONNECTIONS_LOG);

    sendJSON([
        'status' => 'success',
        'message' => 'Stats reset. Monitoring restarted.'
    ]);
}

function exportData() {
    $stats = file_exists(HOURLY_STATS) ? json_decode(file_get_contents(HOURLY_STATS), true) : [];
    $logs = file_exists(CONNECTIONS_LOG) ? file(CONNECTIONS_LOG, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];

    $csv = "Timestamp,Endpoint,Status,Connections_Used,Details\n";
    foreach ($logs as $log) {
        $entry = @json_decode($log, true);
        if ($entry) {
            $csv .= '"' . $entry['timestamp'] . '","' . ($entry['endpoint'] ?? '') . '","' . ($entry['status'] ?? '') . '","' . ($entry['connections_used'] ?? '1') . '","' . str_replace('"', '""', json_encode($entry['details'] ?? [])) . "\"\n";
        }
    }

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="connection-logs-' . date('Y-m-d-H-i-s') . '.csv"');
    echo $csv;
    exit;
}

function sendJSON($data) {
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}
?>
