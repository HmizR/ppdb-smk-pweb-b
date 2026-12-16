<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function require_role($roles)
{
    if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {
        header('Location: ../auth/login.php');
        exit;
    }

    if (!in_array($_SESSION['role'], (array) $roles, true)) {
        http_response_code(403);
        exit('Akses ditolak.');
    }
}

function role_csrf_token()
{
    if (!isset($_SESSION['role_csrf'])) {
        $_SESSION['role_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['role_csrf'];
}

function role_csrf_valid()
{
    return isset($_POST['csrf_token'], $_SESSION['role_csrf'])
        && hash_equals($_SESSION['role_csrf'], $_POST['csrf_token']);
}
?>
