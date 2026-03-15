<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../auth/db.php';
require_once __DIR__ . '/../auth/nav.php';
require_login();

$id = intval($_GET['id'] ?? 0);
if (!$id) { header("Location: /dashboard.php"); exit; }

$stmt = $pdo->prepare("SELECT r.*, u.username as author FROM reports r JOIN users u ON r.created_by = u.id WHERE r.id = ?");
$stmt->execute([$id]);
$report = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$report) { header("Location: /404.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($report['title']) ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f0f2f5; min-height: 100vh; }
        <?= nav_styles() ?>
        .container { max-width: 800px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: white; border-radius: 10px; padding: 2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 2rem; }
        .card h1 { font-size: 1.4rem; color: #1a1a1a; margin-bottom: 0.75rem; }
        .meta { font-size: 0.85rem; color: #777; margin-bottom: 1.5rem; display: flex; gap: 1.5rem; flex-wrap: wrap; align-items: center; }
        .badge { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
        .badge.performance { background: #dbeafe; color: #1e40af; }
        .badge.behavior    { background: #fce7f3; color: #9d174d; }
        .badge.traffic     { background: #d1fae5; color: #065f46; }
        .comment-box { background: #f9f9ff; border-left: 4px solid #4f46e5; padding: 1.25rem 1.5rem; border-radius: 0 8px 8px 0; }
        .comment-box h3 { font-size: 0.85rem; font-weight: 700; color: #4f46e5; margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.05em; }
        .comment-box p { color: #333; font-size: 0.95rem; line-height: 1.6; white-space: pre-wrap; }
        .no-comment { color: #999; font-style: italic; }
        .actions { display: flex; gap: 1rem; align-items: center; margin-top: 1.5rem; }
        a.back { color: #4f46e5; text-decoration: none; font-weight: 500; font-size: 0.9rem; }
        a.back:hover { text-decoration: underline; }
        .export-btn { display: inline-block; padding: 0.65rem 1.25rem; background: #10b981; color: white; border-radius: 6px; text-decoration: none; font-weight: 600; font-size: 0.9rem; }
        .export-btn:hover { background: #059669; }
    </style>
</head>
<body>
    <?php render_nav(htmlspecialchars($report['title'])) ?>
    <div class="container">
        <div class="card">
            <h1><?= htmlspecialchars($report['title']) ?></h1>
            <div class="meta">
                <span class="badge <?= $report['category'] ?>"><?= htmlspecialchars($report['category']) ?></span>
                <span>By <?= htmlspecialchars($report['author']) ?></span>
                <span><?= date('M j, Y g:ia', strtotime($report['created_at'])) ?></span>
            </div>
            <div class="comment-box">
                <h3>Analyst Comment</h3>
                <?php if (!empty($report['analyst_comment'])): ?>
                    <p><?= htmlspecialchars($report['analyst_comment']) ?></p>
                <?php else: ?>
                    <p class="no-comment">No comment was added to this report.</p>
                <?php endif; ?>
            </div>
            <div class="actions">
                <a class="back" href="/dashboard.php">← Back to Dashboard</a>
                <a class="export-btn" href="/export/generate.php?id=<?= $report['id'] ?>">⬇ Export PDF</a>
            </div>
        </div>
    </div>
</body>
</html>