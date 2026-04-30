<?php
require_once __DIR__ . '/../config.php';

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        if (isApiRequest()) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }
        header('Location: /');
        exit;
    }
}

function requireSuperadmin() {
    requireLogin();
    if (!isSuperadmin()) {
        if (isApiRequest()) {
            http_response_code(403);
            echo json_encode(['error' => 'Forbidden: Superadmin access required']);
            exit;
        }
        header('Location: dashboard');
        exit;
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isSuperadmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'superadmin';
}

function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

function getCurrentUsername() {
    return $_SESSION['username'] ?? null;
}

function isApiRequest() {
    return strpos($_SERVER['REQUEST_URI'], '/api/') !== false
        || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);
}
