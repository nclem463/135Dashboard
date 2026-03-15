<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../auth/db.php';
require_once __DIR__ . '/../auth/nav.php';
require_section('behavior');

$saved = false;
$saveError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_analyst()) {
    $title   = trim($_POST['title'] ?? '');
    $comment = trim($_POST['comment'] ?? '');
    if ($title === '') {
        $saveError = 'Please enter a report title.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO reports (title, category, analyst_comment, created_by) VALUES (?, 'behavior', ?, ?)");
        $stmt->execute([$title, $comment, $_SESSION['user_id']]);
        $saved = true;
    }
}

$countsStmt = $pdo->query("SELECT event_type, COUNT(*) as count FROM events
    WHERE event_type IN ('activity_click','activity_scroll','activity_mousemove','activity_keydown','activity_idle_start')
    GROUP BY event_type ORDER BY count DESC");
$counts = $countsStmt->fetchAll(PDO::FETCH_ASSOC);

$chartLabels = json_encode(array_column($counts, 'event_type'));
$chartCounts = json_encode(array_column($counts, 'count'));

$totalClicks = 0;
$totalScrolls = 0;
foreach ($counts as $row) {
    if ($row['event_type'] === 'activity_click')  $totalClicks  = $row['count'];
    if ($row['event_type'] === 'activity_scroll') $totalScrolls = $row['count'];
}

$idleStmt = $pdo->query("SELECT ROUND(AVG(CAST(JSON_UNQUOTE(JSON_EXTRACT(raw_json, '$.idle_duration_ms')) AS DECIMAL(10,2))) / 1000, 1) as avg_idle
    FROM events WHERE event_type = 'activity_idle_end'");
$avgIdle = $idleStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Behavior Report</title>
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
        .stat-card { background: white; border-radius: 10px; padding: 1.5rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); text-align: center; border-top: 3px solid #db2777; }
        .stat-card .value { font-size: 2rem; font-weight: 700; color: #db2777; }
        .stat-card .label { font-size: 0.8rem; color: #777; margin-top: 0.25rem; }
        .chart-wrapper { position: relative; height: 300px; }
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
    </style>
</head>
<body>
    <?php render_nav('Behavior') ?>
    <div class="container">

        <div class="stat-grid">
            <div class="stat-card">
                <div class="value"><?= number_format($totalClicks) ?></div>
                <div class="label">Total Clicks</div>
            </div>
            <div class="stat-card">
                <div class="value"><?= number_format($totalScrolls) ?></div>
                <div class="label">Total Scrolls</div>
            </div>
            <div class="stat-card">
                <div class="value"><?= $avgIdle ? $avgIdle.'s' : '—' ?></div>
                <div class="label">Avg. Idle Duration</div>
            </div>
        </div>

        <div class="card">
            <h2>Activity Breakdown</h2>
            <div class="chart-wrapper">
                <canvas id="behaviorChart"></canvas>
            </div>
        </div>

        <div class="card">
            <div class="card-row">
                <div>
                    <h2>Export Report</h2>
                </div>
                <a href="/export/generate.php?type=behavior" class="export-btn">⬇ Export PDF</a>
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
        const colors = ['#db2777','#4f46e5','#0891b2','#059669','#d97706'];
        new Chart(document.getElementById('behaviorChart'), {
            type: 'bar',
            data: {
                labels: <?= $chartLabels ?>,
                datasets: [{
                    label: 'Count',
                    data: <?= $chartCounts ?>,
                    backgroundColor: colors.slice(0, <?= count($counts) ?>),
                    borderRadius: 6,
                    borderSkipped: false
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