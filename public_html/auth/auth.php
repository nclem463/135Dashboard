<?php
session_start();

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /login.php");
        exit;
    }
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function logout() {
    session_unset();
    session_destroy();
    header("Location: /login.php");
    exit;
}

function get_role() {
    return $_SESSION['role'] ?? null;
}

function is_super_admin() {
    return get_role() === 'super_admin';
}

function is_analyst() {
    return in_array(get_role(), ['super_admin', 'analyst']);
}

function is_viewer() {
    return isset($_SESSION['role']);
}

function require_role($role) {
    require_login();
    $allowed = false;
    switch ($role) {
        case 'super_admin':
            $allowed = is_super_admin();
            break;
        case 'analyst':
            $allowed = is_analyst();
            break;
        case 'viewer':
            $allowed = is_viewer();
            break;
    }
    if (!$allowed) {
        header("Location: /403.php");
        exit;
    }
}

function can_access_section($section) {
    if (is_super_admin()) return true;
    if (!is_analyst()) return false;

    if (!isset($_SESSION['sections'])) return false;
    return in_array($section, $_SESSION['sections']);
}

function require_section($section) {
    require_login();
    if (!can_access_section($section)) {
        header("Location: /403.php");
        exit;
    }
}