<?php
function render_nav($title) {
    $username = htmlspecialchars($_SESSION['username']);
    $role = get_role();
    echo "
    <nav>
        <div class='nav-left'>
            <a href='/dashboard.php'><strong>Analytics Platform</strong></a>
            <span class='nav-sep'>›</span>
            <span>{$title}</span>
        </div>
        <div class='nav-right'>
            <span>Logged in as <strong>{$username}</strong></span>
            <a href='/logout.php'>Logout</a>
        </div>
    </nav>";
}

function nav_styles() {
    return "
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
        .nav-left { display: flex; align-items: center; gap: 0.75rem; }
        .nav-right { display: flex; align-items: center; gap: 1rem; font-size: 0.9rem; }
        .nav-sep { opacity: 0.6; }
    ";
}