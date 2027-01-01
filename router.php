<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/config/const.php');
require_once(__DIR__ . '/config/auth_guard.php');
require_once(CONTROLLERS . 'UserController.php');
require_once(CONTROLLERS . 'UserProfileController.php');
require_once(CONTROLLERS . 'MessageController.php');
require_once(CONTROLLERS . 'AdminController.php');

function handleRequest(string $controller, string $method): void
{
    if (class_exists($controller)) {
        $controllerInstance = new $controller();
        if (method_exists($controllerInstance, $method)) {
            $controllerInstance->$method();
            return;
        }
    }
    show404();
}

function show404(): void
{
    http_response_code(404);
    include(RESOURCES . '/templates/404.html');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_REQUEST['action'] ?? '';

    if ($action === '') {
        header('Location: ' . BASE_URL);
        exit();
    }

    switch ($action) {
        case 'login':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                handleRequest('UserController', 'login');
            } else {
                header('Location: ' . BASE_URL);
                exit();
            }
            break;

        case 'logout':
            requireLogin();
            handleRequest('UserController', 'logout');
            break;

        case 'register':
            if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isLoggedIn()) {
                handleRequest('UserController', 'register');
            } else {
                header('Location: ' . BASE_URL);
                exit();
            }
            break;

        case 'user-profile':
            requireLogin();
            handleRequest('UserProfileController', 'index');
            break;

        case 'update-profile':
            requireLogin();
            requirePost(ROUTER . '?action=user-profile');
            handleRequest('UserProfileController', 'updateProfile');
            break;

        case 'delete-account':
            requireLogin();
            requirePost(ROUTER . '?action=user-profile');
            handleRequest('UserProfileController', 'deleteProfile');
            break;

        case 'messages':
            requireLogin();
            handleRequest('MessageController', 'inbox');
            break;

        case 'send-message':
            requireLogin();
            requirePost(ROUTER . '?action=messages');
            handleRequest('MessageController', 'send');
            break;

        case 'admin-panel':
            requireAdmin();
            handleRequest('AdminController', 'dashboard');
            break;

        case 'add-platform':
            requireAdmin();
            requirePost(ROUTER . '?action=admin-panel');
            handleRequest('AdminController', 'addPlatform');
            break;

        case 'save-game':
            requireAdmin();
            requirePost(ROUTER . '?action=admin-panel');
            handleRequest('AdminController', 'saveGame');
            break;

        case 'delete-game':
            requireAdmin();
            requirePost(ROUTER . '?action=admin-panel');
            handleRequest('AdminController', 'deleteGame');
            break;

        case 'admin-update-user':
            requireAdmin();
            requirePost(ROUTER . '?action=admin-panel');
            handleRequest('AdminController', 'updateUserAdmin');
            break;

        case 'admin-delete-user':
            requireAdmin();
            requirePost(ROUTER . '?action=admin-panel');
            handleRequest('AdminController', 'deleteUserAdmin');
            break;

        default:
            show404();
            break;
    }
}
?>