<?php
require_once __DIR__ . '/auth/auth.php';
require_once __DIR__ . '/auth/db.php';
require_login();

$role     = get_role();
$username = $_SESSION['username'];
$sections = $_SESSION['sections'] ?? [];

$reportsStmt = $pdo->query("SELECT r.id, r.title, r.category, r.created_at, u.username as author
    FROM reports r
    JOIN users u ON r.created_by = u.id
    ORDER BY r.created_at DESC LIMIT 10");
$reports = $reportsStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics Dashboard</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
        }
        nav {
            background: #4f46e5;
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        nav a { color: white; text-decoration: none; font-weight: 500; }
        nav a:hover { text-decoration: underline; }
        .nav-left { display: flex; align-items: center; gap: 2rem; }
        .nav-right { display: flex; align-items: center; gap: 1rem; font-size: 0.9rem; }
        .container {
            max-width: 1100px;
            margin: 2rem auto;
            padding: 0 1rem;
        }
        .welcome-card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .welcome-card h1 { color: #1a1a1a; font-size: 1.4rem; }
        .welcome-card p { color: #666; font-size: 0.9rem; margin-top: 0.25rem; }
        .role-badge {
            padding: 0.35rem 0.9rem;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .role-super_admin { background: #fef3c7; color: #92400e; }
        .role-analyst     { background: #ede9fe; color: #5b21b6; }
        .role-viewer      { background: #d1fae5; color: #065f46; }
        .section-heading {
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #999;
            margin-bottom: 0.75rem;
        }
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .nav-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            text-decoration: none;
            color: inherit;
            transition: transform 0.15s, box-shadow 0.15s;
            display: block;
        }
        .nav-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
        }
        .nav-card .icon { font-size: 2rem; margin-bottom: 0.75rem; }
        .nav-card h3 { font-size: 1rem; color: #1a1a1a; margin-bottom: 0.25rem; }
        .nav-card p { font-size: 0.82rem; color: #777; }
        .nav-card.admin { border-top: 3px solid #f59e0b; }
        .nav-card.report { border-top: 3px solid #4f46e5; }
        .nav-card.saved  { border-top: 3px solid #10b981; }
        .card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }
        .card h2 { font-size: 1rem; color: #1a1a1a; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
        thead tr { background: #4f46e5; color: white; }
        th { padding: 0.75rem 1rem; text-align: left; font-weight: 600; }
        td { padding: 0.7rem 1rem; border-bottom: 1px solid #f0f0f0; color: #333; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f9f9ff; }
        .badge {
            display: inline-block;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
            background: #ede9fe;
            color: #5b21b6;
        }
        .badge.performance { background: #dbeafe; color: #1e40af; }
        .badge.behavior    { background: #fce7f3; color: #9d174d; }
        .badge.traffic     { background: #d1fae5; color: #065f46; }
        .empty { color: #999; text-align: center; padding: 2rem; font-size: 0.9rem; }
        a.view-link { color: #4f46e5; text-decoration: none; font-weight: 500; }
        a.view-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <nav>
        <div class="nav-left">
            <strong>Analytics Platform</strong>
        </div>
        <div class="nav-right">
            <span>Logged in as <strong><?= htmlspecialchars($username) ?></strong></span>
            <a href="/logout.php">Logout</a>
        </div>
    </nav>

    <div class="container">

        <div class="welcome-card">
            <div>
                <h1>Welcome back, <?= htmlspecialchars($username) ?>!</h1>
            </div>
            <span class="role-badge role-<?= $role ?>">
                <?= str_replace('_', ' ', $role) ?>
            </span>
        </div>

        <?php if (is_super_admin()): ?>
            <p class="section-heading">Administration</p>
            <div class="card-grid">
                <a href="/admin/users.php" class="nav-card admin">
                    <div class="icon"></div>
                    <h3>User Management</h3>
                </a>
            </div>

            <p class="section-heading">Reports</p>
            <div class="card-grid">
                <a href="/reports/performance.php" class="nav-card report">
                    <div class="icon"></div>
                    <h3>Performance</h3>
                </a>
                <a href="/reports/behavior.php" class="nav-card report">
                    <div class="icon"></div>
                    <h3>Behavior</h3>
                </a>
                <a href="/reports/traffic.php" class="nav-card report">
                    <div class="icon"></div>
                    <h3>Traffic</h3>
                </a>
            </div>

        <?php elseif (is_analyst()): ?>
            <?php if (!empty($sections)): ?>
                <p class="section-heading">Your Reports</p>
                <div class="card-grid">
                    <?php if (in_array('performance', $sections)): ?>
                        <a href="/reports/performance.php" class="nav-card report">
                            <div class="icon"></div>
                            <h3>Performance</h3>
                        </a>
                    <?php endif; ?>
                    <?php if (in_array('behavior', $sections)): ?>
                        <a href="/reports/behavior.php" class="nav-card report">
                            <div class="icon"></div>
                            <h3>Behavior</h3>
                        </a>
                    <?php endif; ?>
                    <?php if (in_array('traffic', $sections)): ?>
                        <a href="/reports/traffic.php" class="nav-card report">
                            <div class="icon"></div>
                            <h3>Traffic</h3>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="card">
                    <p class="empty">You have not been assigned any report sections yet. Contact your administrator.</p>
                </div>
            <?php endif; ?>

        <?php endif; ?>

        <p class="section-heading">Saved Reports</p>
        <div class="card">
            <h2>Recent Saved Reports</h2>
            <?php if (empty($reports)): ?>
                <p class="empty">No saved reports yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Author</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reports as $report): ?>
                        <tr>
                            <td><?= htmlspecialchars($report['title']) ?></td>
                            <td><span class="badge <?= $report['category'] ?>"><?= htmlspecialchars($report['category']) ?></span></td>
                            <td><?= htmlspecialchars($report['author']) ?></td>
                            <td><?= date('M j, Y', strtotime($report['created_at'])) ?></td>
                            <td><a class="view-link" href="/reports/view.php?id=<?= $report['id'] ?>">View →</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </div>
</body>
</html>