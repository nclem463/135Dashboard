<?php
require_once __DIR__ . '/../auth/auth.php';
require_once __DIR__ . '/../auth/db.php';
require_once __DIR__ . '/../auth/nav.php';
require_role('super_admin');

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $role     = $_POST['role'] ?? 'viewer';

        if (!in_array($role, ['super_admin', 'analyst', 'viewer'])) {
            $error = 'Invalid role selected.';
        } elseif (empty($username) || empty($password)) {
            $error = 'Username and password are required.';
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                $stmt->execute([$username, $password, $role]);
                $newId = $pdo->lastInsertId();

                if ($role === 'analyst') {
                    $sections = $_POST['sections'] ?? [];
                    foreach ($sections as $section) {
                        if (in_array($section, ['performance', 'behavior', 'traffic'])) {
                            $s = $pdo->prepare("INSERT INTO analyst_sections (user_id, section) VALUES (?, ?)");
                            $s->execute([$newId, $section]);
                        }
                    }
                }
                $success = "User '{$username}' created successfully.";
            } catch (PDOException $e) {
                $error = 'Username already exists.';
            }
        }
    }

    if ($action === 'delete_user') {
        $uid = intval($_POST['user_id'] ?? 0);
        if ($uid === $_SESSION['user_id']) {
            $error = 'You cannot delete your own account.';
        } elseif ($uid > 0) {
            $pdo->prepare("DELETE FROM analyst_sections WHERE user_id = ?")->execute([$uid]);
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$uid]);
            $success = 'User deleted.';
        }
    }

    if ($action === 'update_sections') {
        $uid      = intval($_POST['user_id'] ?? 0);
        $sections = $_POST['sections'] ?? [];
        if ($uid > 0) {
            $pdo->prepare("DELETE FROM analyst_sections WHERE user_id = ?")->execute([$uid]);
            foreach ($sections as $section) {
                if (in_array($section, ['performance', 'behavior', 'traffic'])) {
                    $s = $pdo->prepare("INSERT INTO analyst_sections (user_id, section) VALUES (?, ?)");
                    $s->execute([$uid, $section]);
                }
            }
            $success = 'Sections updated.';
        }
    }
}

$users = $pdo->query("SELECT u.id, u.username, u.role, u.created_at,
    GROUP_CONCAT(a.section ORDER BY a.section SEPARATOR ',') as sections
    FROM users u
    LEFT JOIN analyst_sections a ON u.id = a.user_id
    GROUP BY u.id ORDER BY u.id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>User Management</title>
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f0f2f5; min-height: 100vh; }
            <?= nav_styles() ?>
            .container { max-width: 1100px; margin: 2rem auto; padding: 0 1rem; }
            .card { background: white; border-radius: 10px; padding: 2rem; box-shadow: 0 2px 8px rgba(0,0,0,0.08); margin-bottom: 2rem; }
            .card h2 { font-size: 1.1rem; color: #1a1a1a; margin-bottom: 0.4rem; }
            .card .subtitle { color: #777; font-size: 0.875rem; margin-bottom: 1.5rem; }
            .form-row { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1rem; }
            label { display: block; font-size: 0.875rem; font-weight: 500; color: #444; margin-bottom: 0.4rem; }
            input[type="text"], input[type="password"], select {
                width: 100%; padding: 0.65rem 0.85rem; border: 1px solid #ddd;
                border-radius: 6px; font-size: 0.95rem; font-family: inherit;
            }
            input:focus, select:focus { outline: none; border-color: #4f46e5; }
            .checkbox-group { display: flex; gap: 1rem; margin-top: 0.5rem; flex-wrap: wrap; }
            .checkbox-group label { font-weight: 400; display: flex; align-items: center; gap: 0.4rem; cursor: pointer; }
            button { padding: 0.65rem 1.5rem; background: #4f46e5; color: white; border: none; border-radius: 6px; font-size: 0.9rem; font-weight: 600; cursor: pointer; }
            button:hover { background: #4338ca; }
            button.danger { background: #dc2626; }
            button.danger:hover { background: #b91c1c; }
            button.small { padding: 0.4rem 0.9rem; font-size: 0.8rem; }
            table { width: 100%; border-collapse: collapse; font-size: 0.875rem; }
            thead tr { background: #4f46e5; color: white; }
            th { padding: 0.75rem 1rem; text-align: left; font-weight: 600; }
            td { padding: 0.7rem 1rem; border-bottom: 1px solid #f0f0f0; color: #333; vertical-align: middle; }
            tr:last-child td { border-bottom: none; }
            tr:hover td { background: #f9f9ff; }
            .role-badge { display: inline-block; padding: 0.2rem 0.55rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
            .role-super_admin { background: #fef3c7; color: #92400e; }
            .role-analyst     { background: #ede9fe; color: #5b21b6; }
            .role-viewer      { background: #d1fae5; color: #065f46; }
            .success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; padding: 0.65rem 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.875rem; }
            .error-msg { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 0.65rem 1rem; border-radius: 6px; margin-bottom: 1.5rem; font-size: 0.875rem; }
            .section-tag { display: inline-block; padding: 0.15rem 0.5rem; border-radius: 999px; font-size: 0.72rem; font-weight: 600; background: #f3f4f6; color: #555; margin-right: 0.25rem; }
            details { margin-top: 0.5rem; }
            details summary { cursor: pointer; font-size: 0.8rem; color: #4f46e5; font-weight: 500; }
            details form { margin-top: 0.75rem; }
            @media (max-width: 700px) { .form-row { grid-template-columns: 1fr; } }
        </style>
    </head>
    <body>
        <?php render_nav('User Management') ?>
        <div class="container">

            <?php if ($success): ?>
                <div class="success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="error-msg"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <h2>Add New User</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="add_user">
                    <div class="form-row">
                        <div>
                            <label>Username</label>
                            <input type="text" name="username" required>
                        </div>
                        <div>
                            <label>Password</label>
                            <input type="password" name="password" required>
                        </div>
                        <div>
                            <label>Role</label>
                            <select name="role" id="new-role" onchange="toggleSections('new-sections', this.value)">
                                <option value="viewer">Viewer</option>
                                <option value="analyst">Analyst</option>
                                <option value="super_admin">Super Admin</option>
                            </select>
                        </div>
                    </div>
                    <div id="new-sections" style="display:none; margin-bottom: 1rem;">
                        <label>Allowed Sections</label>
                        <div class="checkbox-group">
                            <label><input type="checkbox" name="sections[]" value="performance"> Performance</label>
                            <label><input type="checkbox" name="sections[]" value="behavior"> Behavior</label>
                            <label><input type="checkbox" name="sections[]" value="traffic"> Traffic</label>
                        </div>
                    </div>
                    <button type="submit">Add User</button>
                </form>
            </div>

            <div class="card">
                <h2>All Users</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Sections</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td><?= htmlspecialchars($u['username']) ?></td>
                            <td><span class="role-badge role-<?= $u['role'] ?>"><?= str_replace('_', ' ', $u['role']) ?></span></td>
                            <td>
                                <?php if ($u['role'] === 'analyst' && $u['sections']): ?>
                                    <?php foreach (explode(',', $u['sections']) as $sec): ?>
                                        <span class="section-tag"><?= htmlspecialchars($sec) ?></span>
                                    <?php endforeach; ?>
                                    <details>
                                        <summary>Edit sections</summary>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_sections">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <div class="checkbox-group">
                                                <?php $userSecs = explode(',', $u['sections'] ?? ''); ?>
                                                <label><input type="checkbox" name="sections[]" value="performance" <?= in_array('performance', $userSecs) ? 'checked' : '' ?>> Performance</label>
                                                <label><input type="checkbox" name="sections[]" value="behavior" <?= in_array('behavior', $userSecs) ? 'checked' : '' ?>> Behavior</label>
                                                <label><input type="checkbox" name="sections[]" value="traffic" <?= in_array('traffic', $userSecs) ? 'checked' : '' ?>> Traffic</label>
                                            </div>
                                            <button type="submit" class="small" style="margin-top:0.5rem;">Save</button>
                                        </form>
                                    </details>
                                <?php elseif ($u['role'] === 'analyst'): ?>
                                    <span style="color:#999; font-size:0.85rem;">None assigned</span>
                                    <details>
                                        <summary>Add sections</summary>
                                        <form method="POST">
                                            <input type="hidden" name="action" value="update_sections">
                                            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                            <div class="checkbox-group">
                                                <label><input type="checkbox" name="sections[]" value="performance"> Performance</label>
                                                <label><input type="checkbox" name="sections[]" value="behavior"> Behavior</label>
                                                <label><input type="checkbox" name="sections[]" value="traffic"> Traffic</label>
                                            </div>
                                            <button type="submit" class="small" style="margin-top:0.5rem;">Save</button>
                                        </form>
                                    </details>
                                <?php else: ?>
                                    <span style="color:#ccc;">—</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                                <form method="POST" onsubmit="return confirm('Delete <?= htmlspecialchars($u['username']) ?>?')">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                    <button type="submit" class="danger small">Delete</button>
                                </form>
                                <?php else: ?>
                                    <span style="color:#ccc; font-size:0.85rem;">You</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </div>
        <script>
            function toggleSections(id, role) {
                document.getElementById(id).style.display = role === 'analyst' ? 'block' : 'none';
            }
        </script>
    </body>
</html>