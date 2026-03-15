<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../auth/db.php';
require_login();

require_once __DIR__ . '/../vendor/autoload.php';

$type     = $_GET['type'] ?? '';
$reportId = intval($_GET['id'] ?? 0);

$allowedTypes = ['performance', 'behavior', 'traffic'];

if (!in_array($type, $allowedTypes) && !$reportId) {
    header("Location: /dashboard.php");
    exit;
}

$exportDir = __DIR__ . '/../exports/';
if (!is_dir($exportDir)) {
    mkdir($exportDir, 0755, true);
}

$tmpDir = __DIR__ . '/../tmp/mpdf';
if (!is_dir($tmpDir)) {
    mkdir($tmpDir, 0755, true);
}

$mpdf = new \Mpdf\Mpdf([
    'margin_top'    => 15,
    'margin_bottom' => 15,
    'margin_left'   => 15,
    'margin_right'  => 15,
    'tempDir'       => $tmpDir,
]);

$css = "
    body { font-family: Arial, sans-serif; color: #1a1a1a; font-size: 13px; }
    h1 { font-size: 22px; color: #4f46e5; margin-bottom: 4px; }
    h2 { font-size: 15px; color: #333; margin-top: 20px; margin-bottom: 6px; border-bottom: 1px solid #e5e7eb; padding-bottom: 4px; }
    .meta { font-size: 11px; color: #777; margin-bottom: 16px; }
    .stat-grid { display: flex; gap: 12px; margin-bottom: 20px; flex-wrap: wrap; }
    .stat-card { border: 1px solid #e5e7eb; border-radius: 8px; padding: 12px 18px; min-width: 140px; text-align: center; border-top: 3px solid #4f46e5; }
    .stat-card .value { font-size: 22px; font-weight: bold; color: #4f46e5; }
    .stat-card .label { font-size: 10px; color: #777; margin-top: 3px; }
    table { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 8px; }
    thead tr { background: #4f46e5; color: white; }
    th { padding: 8px 10px; text-align: left; }
    td { padding: 7px 10px; border-bottom: 1px solid #f0f0f0; }
    tr:nth-child(even) td { background: #f9f9ff; }
    .comment-box { background: #f5f3ff; border-left: 4px solid #4f46e5; padding: 12px 16px; border-radius: 0 6px 6px 0; margin-top: 8px; }
    .comment-box p { font-size: 12px; color: #333; line-height: 1.6; white-space: pre-wrap; }
    .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 10px; font-weight: bold; }
    .badge-performance { background: #dbeafe; color: #1e40af; }
    .badge-behavior    { background: #fce7f3; color: #9d174d; }
    .badge-traffic     { background: #d1fae5; color: #065f46; }
    .footer { font-size: 10px; color: #aaa; text-align: right; margin-top: 30px; border-top: 1px solid #e5e7eb; padding-top: 8px; }
";

$html = '';
$filename = '';

if ($reportId) {
    $stmt = $pdo->prepare("SELECT r.*, u.username as author FROM reports r JOIN users u ON r.created_by = u.id WHERE r.id = ?");
    $stmt->execute([$reportId]);
    $report = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$report) { header("Location: /404.php"); exit; }

    $filename  = 'report_' . $reportId . '_' . date('Ymd') . '.pdf';
    $badgeClass = 'badge-' . $report['category'];

    $html = "
        <h1>" . htmlspecialchars($report['title']) . "</h1>
        <div class='meta'>
            <span class='badge {$badgeClass}'>" . htmlspecialchars($report['category']) . "</span>
            &nbsp; By " . htmlspecialchars($report['author']) . "
            &nbsp;|&nbsp; " . date('M j, Y g:ia', strtotime($report['created_at'])) . "
        </div>
        <h2>Analyst Comment</h2>
        <div class='comment-box'>
            <p>" . (!empty($report['analyst_comment']) ? htmlspecialchars($report['analyst_comment']) : 'No comment was added to this report.') . "</p>
        </div>
    ";

} elseif ($type === 'performance') {
    require_section('performance');

    $ttfbStmt = $pdo->query("SELECT
        ROUND(AVG(CAST(JSON_UNQUOTE(JSON_EXTRACT(raw_json, '$.timing_ttfb')) AS DECIMAL(10,2))), 0) as avg_ttfb,
        ROUND(AVG(CAST(JSON_UNQUOTE(JSON_EXTRACT(raw_json, '$.timing_total_load')) AS DECIMAL(10,2))), 0) as avg_load,
        ROUND(AVG(CAST(JSON_UNQUOTE(JSON_EXTRACT(raw_json, '$.timing_dom_interactive')) AS DECIMAL(10,2))), 0) as avg_interactive
        FROM events WHERE event_type = 'performance'");
    $ttfb = $ttfbStmt->fetch(PDO::FETCH_ASSOC);

    $histStmt = $pdo->query("SELECT DATE(timestamp) as day,
        ROUND(AVG(CAST(JSON_UNQUOTE(JSON_EXTRACT(raw_json, '$.timing_total_load')) AS DECIMAL(10,2))), 0) as avg_load
        FROM events WHERE event_type = 'performance'
        GROUP BY DATE(timestamp) ORDER BY day DESC LIMIT 14");
    $hist = $histStmt->fetchAll(PDO::FETCH_ASSOC);

    $filename = 'performance_' . date('Ymd') . '.pdf';
    $rows = '';
    foreach ($hist as $row) {
        $rows .= "<tr><td>{$row['day']}</td><td>{$row['avg_load']} ms</td></tr>";
    }

    $html = "
        <h1>Performance Report</h1>
        <div class='meta'>Generated on " . date('M j, Y g:ia') . " by " . htmlspecialchars($_SESSION['username']) . "</div>
        <div class='stat-grid'>
            <div class='stat-card'><div class='value'>" . ($ttfb['avg_ttfb'] ? $ttfb['avg_ttfb'].'ms' : '—') . "</div><div class='label'>Avg. TTFB</div></div>
            <div class='stat-card'><div class='value'>" . ($ttfb['avg_load'] ? $ttfb['avg_load'].'ms' : '—') . "</div><div class='label'>Avg. Load Time</div></div>
            <div class='stat-card'><div class='value'>" . ($ttfb['avg_interactive'] ? $ttfb['avg_interactive'].'ms' : '—') . "</div><div class='label'>Avg. DOM Interactive</div></div>
        </div>
        <h2>Daily Avg. Load Time — Last 14 Days</h2>
        <table>
            <thead><tr><th>Date</th><th>Avg. Load Time</th></tr></thead>
            <tbody>{$rows}</tbody>
        </table>
    ";

} elseif ($type === 'behavior') {
    require_section('behavior');

    $countsStmt = $pdo->query("SELECT event_type, COUNT(*) as count FROM events
        WHERE event_type IN ('activity_click','activity_scroll','activity_mousemove','activity_keydown','activity_idle_start')
        GROUP BY event_type ORDER BY count DESC");
    $counts = $countsStmt->fetchAll(PDO::FETCH_ASSOC);

    $idleStmt = $pdo->query("SELECT ROUND(AVG(CAST(JSON_UNQUOTE(JSON_EXTRACT(raw_json, '$.idle_duration_ms')) AS DECIMAL(10,2))) / 1000, 1) as avg_idle
        FROM events WHERE event_type = 'activity_idle_end'");
    $avgIdle = $idleStmt->fetchColumn();

    $totalClicks = 0; $totalScrolls = 0;
    foreach ($counts as $row) {
        if ($row['event_type'] === 'activity_click')  $totalClicks  = $row['count'];
        if ($row['event_type'] === 'activity_scroll') $totalScrolls = $row['count'];
    }

    $filename = 'behavior_' . date('Ymd') . '.pdf';
    $rows = '';
    foreach ($counts as $row) {
        $rows .= "<tr><td>{$row['event_type']}</td><td>" . number_format($row['count']) . "</td></tr>";
    }

    $html = "
        <h1>Behavior Report</h1>
        <div class='meta'>Generated on " . date('M j, Y g:ia') . " by " . htmlspecialchars($_SESSION['username']) . "</div>
        <div class='stat-grid'>
            <div class='stat-card'><div class='value'>" . number_format($totalClicks) . "</div><div class='label'>Total Clicks</div></div>
            <div class='stat-card'><div class='value'>" . number_format($totalScrolls) . "</div><div class='label'>Total Scrolls</div></div>
            <div class='stat-card'><div class='value'>" . ($avgIdle ? $avgIdle.'s' : '—') . "</div><div class='label'>Avg. Idle Duration</div></div>
        </div>
        <h2>Activity Breakdown</h2>
        <table>
            <thead><tr><th>Event Type</th><th>Count</th></tr></thead>
            <tbody>{$rows}</tbody>
        </table>
    ";

} elseif ($type === 'traffic') {
    require_section('traffic');

    $pageStmt = $pdo->query("SELECT page, COUNT(*) as visits FROM events
        WHERE event_type = 'activity_page_enter'
        GROUP BY page ORDER BY visits DESC LIMIT 10");
    $pages = $pageStmt->fetchAll(PDO::FETCH_ASSOC);

    $sessionStmt = $pdo->query("SELECT COUNT(DISTINCT session_id) as total FROM events");
    $totalSessions = $sessionStmt->fetchColumn();

    $referrerStmt = $pdo->query("SELECT referrer, COUNT(*) as count FROM events
        WHERE event_type = 'activity_page_enter' AND referrer != 'direct' AND referrer != ''
        GROUP BY referrer ORDER BY count DESC LIMIT 5");
    $referrers = $referrerStmt->fetchAll(PDO::FETCH_ASSOC);

    $filename = 'traffic_' . date('Ymd') . '.pdf';
    $pageRows = '';
    foreach ($pages as $p) {
        $path = parse_url($p['page'], PHP_URL_PATH) ?: $p['page'];
        $pageRows .= "<tr><td>" . htmlspecialchars($path) . "</td><td>" . number_format($p['visits']) . "</td></tr>";
    }
    $refRows = '';
    foreach ($referrers as $r) {
        $refRows .= "<tr><td>" . htmlspecialchars($r['referrer']) . "</td><td>" . number_format($r['count']) . "</td></tr>";
    }

    $html = "
        <h1>Traffic Report</h1>
        <div class='meta'>Generated on " . date('M j, Y g:ia') . " by " . htmlspecialchars($_SESSION['username']) . "</div>
        <div class='stat-grid'>
            <div class='stat-card'><div class='value'>" . number_format($totalSessions) . "</div><div class='label'>Total Sessions</div></div>
            <div class='stat-card'><div class='value'>" . count($pages) . "</div><div class='label'>Unique Pages</div></div>
        </div>
        <h2>Top Pages</h2>
        <table>
            <thead><tr><th>Page</th><th>Visits</th></tr></thead>
            <tbody>{$pageRows}</tbody>
        </table>
        <h2>Top Referrers</h2>
        <table>
            <thead><tr><th>Referrer</th><th>Count</th></tr></thead>
            <tbody>" . ($refRows ?: '<tr><td colspan="2" style="color:#999">No referrer data yet.</td></tr>') . "</tbody>
        </table>
    ";
}

$html .= "<div class='footer'>Analytics Platform &mdash; Exported " . date('M j, Y g:ia') . "</div>";

$mpdf->WriteHTML("<style>{$css}</style>" . $html);

$filepath = $exportDir . $filename;
$mpdf->Output($filepath, 'F');

$url = '/exports/' . $filename;
header("Location: {$url}");
exit;