<?php
require_once(dirname(__DIR__) . '/config/auth_guard.php');

$fallback = '/videogame_collection/collections.php';
requirePost($fallback);

$ownerId = isset($_POST['owner_id']) && is_numeric($_POST['owner_id']) ? (int) $_POST['owner_id'] : 0;
if ($ownerId <= 0) {
    header('Location: ' . $fallback . '?result=error&msg=' . urlencode('Colección no válida.'));
    exit();
}

$_SESSION['active_collection_owner'] = $ownerId;
$_SESSION['collection_edit_mode'] = false; // siempre inicia en modo lectura

header('Location: /videogame_collection/resources/views/collections/view_collection.php');
exit();
?>