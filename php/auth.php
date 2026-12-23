<?php
/**
 * auth.php
 *
 * Utilidades de sesión, autenticación y control de acceso por roles.
 */

function iniciarSesionSegura() {
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $isHttps,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function sendJsonResponse(array $payload, int $httpCode = 200) {
    http_response_code($httpCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function getAuthenticatedUser() {
    iniciarSesionSegura();
    if (empty($_SESSION['user']) || empty($_SESSION['user']['id'])) {
        return null;
    }
    return $_SESSION['user'];
}

function requireAuth() {
    $user = getAuthenticatedUser();
    if (!$user) {
        sendJsonResponse([
            'success' => false,
            'message' => 'Sesión expirada o no autenticada.'
        ], 401);
    }
    return $user;
}

function requireRole(array $allowedRoles) {
    $user = requireAuth();
    if (!in_array($user['rol'], $allowedRoles, true)) {
        sendJsonResponse([
            'success' => false,
            'message' => 'No tienes permisos para realizar esta acción.'
        ], 403);
    }
    return $user;
}
