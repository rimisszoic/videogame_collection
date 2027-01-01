<?php
require_once(dirname(__DIR__) . '/config/const.php');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (defined('ROOT') && defined('MODELS')) {
    require_once(ROOT . MODELS . 'Connection.php');
} else {
    require_once(dirname(__DIR__) . '/model/Connection.php');
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] > 0;
}

function requireLogin(string $msg = 'Debes iniciar sesión para acceder.'): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '?result=error&msg=' . urlencode($msg));
        exit();
    }
}

function requirePost($fallbackUrl): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ' . $fallbackUrl);
        exit();
    }
}

function isAdmin(): bool
{
    if (!isLoggedIn() || !isset($_SESSION['user_role'])) {
        return false;
    }

    $roleId = (int) $_SESSION['user_role'];
    $conn = null;
    try {
        $conn = new Connection();
        $conn->connect();
        $stmt = $conn->prepare('SELECT nombre FROM roles WHERE id = :id LIMIT 1');
        $stmt->bindParam(':id', $roleId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $roleName = strtolower((string) ($row['nombre'] ?? ''));
        return in_array($roleName, ['admin', 'superadmin'], true);
    } catch (Exception $e) {
        error_log('[' . date('Y-m-d H:i:s') . '] isAdmin error: ' . $e->getMessage() . PHP_EOL, 3, LOGS . 'errors.log');
        return false;
    } finally {
        if ($conn !== null) {
            $conn->close();
        }
    }
}

function requireAdmin(): void
{
    requireLogin('Acceso restringido.');
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '?result=error&msg=' . urlencode('No tienes permisos de administrador.'));
        exit();
    }
}

function isCollectionEditActive(): bool
{
    if (!isLoggedIn()) {
        return false;
    }

    $currentUserId = (int) $_SESSION['user_id'];
    $activeOwnerId = (int) ($_SESSION['active_collection_owner'] ?? 0);
    return ($activeOwnerId > 0 && $activeOwnerId === $currentUserId) && !empty($_SESSION['collection_edit_mode']);
}
?>