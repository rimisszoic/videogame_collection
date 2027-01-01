<?php
require_once(dirname(__DIR__) . '/config/auth_guard.php');

$redirectUrl = '/videogame_collection/resources/views/collections/view_collection.php';
requirePost($redirectUrl);
requireLogin('Debes iniciar sesión.');

$activeOwner = (int) ($_SESSION['active_collection_owner'] ?? 0);
$currentUser = (int) $_SESSION['user_id'];

if ($activeOwner === 0 && $currentUser > 0) {
    $activeOwner = $currentUser;
    $_SESSION['active_collection_owner'] = $currentUser;
}

if ($activeOwner !== $currentUser) {
    $_SESSION['collection_edit_mode'] = false;
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Solo puedes editar tu propia colección.'));
    exit();
}

$_SESSION['collection_edit_mode'] = empty($_SESSION['collection_edit_mode']);
$msg = $_SESSION['collection_edit_mode'] ? 'Modo edición activado.' : 'Modo lectura activado.';
header('Location: ' . $redirectUrl . '?result=ok&msg=' . urlencode($msg));
exit();
?>