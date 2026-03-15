<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../auth/db.php';
require_once __DIR__ . '/../auth/nav.php';
require_section('traffic');

$saved = false;
$saveError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_analyst()) {
    $title   = trim($_POST['title'] ?? '');
    $comment = trim($_POST['comment'] ?? '');
    if ($title === '') {
        $saveError = 'Please enter a report title.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO reports (title, category, analyst_comment, created_by) VALUES (?, 'traffic', ?, ?)");
        $stmt->execute([$title, $comment, $_SESSION['user_id']]);
        $saved = true;
    }
}

$pageStmt = $pdo->query("SELECT page, COUNT(*) as visits FROM events
    WHERE event_type = 'activity_page_enter'
    GROUP BY page ORDER BY visits DESC LIMIT 10");
$pages = $pageStmt->fetchAll(PDO::FETCH_ASSOC);

$chartLabels = json_encode(array_map(function($p) {
    $path = parse_url($p['page'], PHP_URL_PATH);
    return $path ?: $p['page'];
}, $pages));
$chartVisits = json_encode(array_column($pages, 'visits'));

$sessionStmt = $pdo->query("SELECT COUNT(DISTINCT session_id) as total FROM events");
$totalSessions = $sessionStmt->fetchColumn();

$referrerStmt = $pdo->query("SELECT referrer, COUNT(*) as count FROM events
    WHERE event_type = 'activity_page_enter' AND referrer != 'direct' AND referrer != ''
    GROUP BY referrer ORDER BY count DESC LIMIT 5");
$referrers = $referrerStmt->fetchAll(PDO::FETCH_ASSOC);

$dailyStmt = $pdo->query("SELECT DATE(timestamp) as day, COUNT(DISTINCT session_id) as sessions
    FROM events GROUP BY DATE(timestamp) ORDER BY day DESC LIMIT 14");
$daily = array_reverse($dailyStmt->fetchAll(PDO::FETCH_ASSOC));

$dailyLabels = json_encode(array_column($daily, 'day'));
$dailyData   = json_encode(array_column($daily, 'sessions'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Traffic Report</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f0f2f5; min-height: 100vh; }
        <?= nav_styles() ?>
        .container { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: white; border-radius: 10px; padding: 2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 2rem; }
        .card h2 { font-size: 1.1rem; color: #1a1a1a; margin-bottom: 0.4rem; }
        .card .subtitle { color: #777; font-size: 0.875rem; margin-bottom: 1.5rem; }
        .card-row { display: flex; justify-content: space-between; align-items: center; }
        .stat-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
        .stat-card { background: white; border-radius: 10px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); text-align: center; border-top: 3px solid #10b981; }
        .stat-card .value { font-size: 2rem; font-weight: 700; color: #10b981; }
        .stat-card .label { font-size: 0.8rem; color: #777; margin-top: 0.25rem; }
        .chart-wrapper { position: relative; height: 300px; }
        .two-col { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        thead tr { background: #4f46e5; color: white; }
        th { padding: 0.75rem 1rem; text-align: left; font-weight: 600; }
        td { padding: 0.7rem 1rem; border-bottom: 1px solid #f0f0f0; color: #333; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9ff; }
        textarea { width: 100%; padding: 0.75rem; border: 1px solid #ddd; border-radius: 6px; font-size: 0.9rem; resize: vertical; min-height: 100px; font-family: inherit; }
        textarea:focus { outline: none; border-color: #4f46e5; }
        input[type="text"] { width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd; border-radius: 6px; font-size: 1rem; margin-bottom: 1rem; font-family: inherit; }
        input[type="text"]:focus { outline: none; border-color: #4f46e5; }
        label { display: block; font-size: 0.875rem; font-weight: 500; color: #444; margin-bottom: 0.4rem; }
        button { margin-top: 1rem; padding: 0.65rem 1.5rem; background: #4f46e5; color: white; border: none; border-radius: 6px; font-size: 0.95rem; font-weight: 600; cursor: pointer; }
        button:hover { background: #4338ca; }
        .export-btn { display: inline-block; padding: 0.65rem 1.25rem; background: #10b981; color: white; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.9rem; white-space: nowrap; }
        .export-btn:hover { background: #059669; }
        .success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; padding: 0.65rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.875rem; }
        .error-msg { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 0.65rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.875rem; }
        .empty { color: #999; text-align: center; padding: 1.5rem; font-size: 0.9rem; }
        @media (max-width: 700px) { .two-col { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <?php render_nav('Traffic') ?>
    <div class="container">

        <div class="stat-grid">
            <div class="stat-card">
                <div class="value"><?= number_format($totalSessions) ?></div>
                <div class="label">Total Sessions</div>
            </div>
            <div class="stat-card">
                <div class="value"><?= count($pages) ?></div>
                <div class="label">Unique Pages Tracked</div>
            </div>
            <div class="stat-card">
                <div class="value"><?= count($referrers) ?></div>
                <div class="label">Referrer Sources</div>
            </div>
        </div>

        <div class="card">
            <h2>Daily Sessions — Last 14 Days</h2>
            <div class="chart-wrapper">
                <canvas id="dailyChart"></canvas>
            </div>
        </div>

        <div class="two-col">
            <div class="card">
                <h2>Top Pages</h2>
                <?php if (empty($pages)): ?>
                <?php else: ?>
                    <table>
                        <thead><tr><th>Page</th><th>Visits</th></tr></thead>
                        <tbody>
                            <?php foreach ($pages as $p): ?>
                            <tr>
                                <td><?= htmlspecialchars(parse_url($p['page'], PHP_URL_PATH) ?: $p['page']) ?></td>
                                <td><?= number_format($p['visits']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            <div class="card">
                <h2>Top Referrers</h2>
                <?php if (empty($referrers)): ?>
                <?php else: ?>
                    <table>
                        <thead><tr><th>Referrer</th><th>Count</th></tr></thead>
                        <tbody>
                            <?php foreach ($referrers as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['referrer']) ?></td>
                                <td><?= number_format($r['count']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-row">
                <div>
                    <h2>Export Report</h2>
                </div>
                <a href="/export/generate.php?type=traffic" class="export-btn">⬇ Export PDF</a>
            </div>
        </div>

        <?php if (is_analyst()): ?>
        <div class="card">
            <h2>Save Report</h2>
            <?php if ($saved): ?>
                <div class="success">Report saved successfully.</div>
            <?php endif; ?>
            <?php if ($saveError): ?>
                <div class="error-msg"><?= htmlspecialchars($saveError) ?></div>
            <?php endif; ?>
            <form method="POST">
                <label>Report Title</label>
                <input type="text" name="title" required>
                <label>Analyst Comment</label>
                <textarea name="comment"></textarea>
                <button type="submit">Save Report</button>
            </form>
        </div>
        <?php endif; ?>

    </div>
    <script>
        new Chart(document.getElementById('dailyChart'), {
            type: 'line',
            data: {
                labels: <?= $dailyLabels ?>,
                datasets: [{
                    label: 'Sessions',
                    data: <?= $dailyData ?>,
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16,185,129,0.08)',
                    borderWidth: 2,
                    pointRadius: 4,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid: { color: '#f0f0f0' } }
                }
            }
        });
    </script>
</body>
</html>