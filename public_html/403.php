<?php
require_once __DIR__ . '/auth/auth.php';
http_response_code(403);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 - Access Denied</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f0f2f5;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
        }
        .card {
            background: white;
            padding: 3rem;
            border-radius: 10px;
            box-shadow: 0 2px 16px rgba(0,0,0,0.1);
            text-align: center;
            max-width: 420px;
        }
        .code { font-size: 4rem; font-weight: 800; color: #4f46e5; margin-bottom: 0.5rem; }
        h1 { font-size: 1.3rem; color: #1a1a1a; margin-bottom: 0.75rem; }
        p { color: #666; font-size: 0.95rem; margin-bottom: 1.5rem; }
        a {
            display: inline-block;
            padding: 0.65rem 1.5rem;
            background: #4f46e5;
            color: white;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
        }
        a:hover { background: #4338ca; }
    </style>
</head>
<body>
    <div class="card">
        <div class="code">403</div>
        <h1>Access Denied</h1>
        <p>You don't have permission to view this page. If you think this is a mistake, contact your administrator.</p>
        <?php if (is_logged_in()): ?>
            <a href="/dashboard.php">Back to Dashboard</a>
        <?php else: ?>
            <a href="/login.php">Go to Login</a>
        <?php endif; ?>
    </div>
</body>
</html>