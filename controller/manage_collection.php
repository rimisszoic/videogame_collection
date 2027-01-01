<?php
require_once(dirname(__DIR__) . '/config/auth_guard.php');

$redirectUrl = '/videogame_collection/resources/views/collections/view_collection.php';
requireLogin('Debes iniciar sesión.');
requirePost($redirectUrl);

if (!isCollectionEditActive()) {
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Activa el modo edición (lápiz) para modificar tu colección.'));
    exit();
}

$userId = (int) $_SESSION['user_id'];
$op = $_POST['op'] ?? '';
$conn = null;

try {
    $conn = new Connection();
    $conn->connect();
    $pdo = $conn->returnConnection();

    $stmtCol = $pdo->prepare('SELECT id FROM colecciones WHERE usuario = :uid LIMIT 1');
    $stmtCol->bindParam(':uid', $userId, PDO::PARAM_INT);
    $stmtCol->execute();
    $colRow = $stmtCol->fetch(PDO::FETCH_ASSOC);

    if (!$colRow) {
        header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('No se encontró tu colección.'));
        exit();
    }
    $collectionId = (int) $colRow['id'];

    if ($op === 'add_game') {
        $gameId = isset($_POST['game_id']) && is_numeric($_POST['game_id']) ? (int) $_POST['game_id'] : 0;
        if ($gameId <= 0) {
            header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Selecciona un videojuego válido.'));
            exit();
        }
        $checkDup = $pdo->prepare('SELECT 1 FROM coleccion_juegos WHERE coleccion = :cid AND juego = :gid LIMIT 1');
        $checkDup->execute([':cid' => $collectionId, ':gid' => $gameId]);
        if ($checkDup->fetch()) {
            header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Ese videojuego ya está en tu colección.'));
            exit();
        }
        $ins = $pdo->prepare('INSERT INTO coleccion_juegos (coleccion, juego) VALUES (:cid, :gid)');
        $ins->execute([':cid' => $collectionId, ':gid' => $gameId]);
        header('Location: ' . $redirectUrl . '?result=ok&msg=' . urlencode('Videojuego añadido a tu colección.'));
        exit();
    }

    if ($op === 'remove_game') {
        $gameId = isset($_POST['game_id']) && is_numeric($_POST['game_id']) ? (int) $_POST['game_id'] : 0;
        if ($gameId <= 0) {
            header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Videojuego no válido.'));
            exit();
        }
        $pdo->beginTransaction();
        $pdo->prepare('DELETE FROM galeria_coleccion WHERE coleccion = :cid AND juego = :gid')->execute([':cid' => $collectionId, ':gid' => $gameId]);
        $pdo->prepare('DELETE FROM coleccion_juegos WHERE coleccion = :cid AND juego = :gid')->execute([':cid' => $collectionId, ':gid' => $gameId]);
        $pdo->commit();
        header('Location: ' . $redirectUrl . '?result=ok&msg=' . urlencode('Videojuego eliminado de tu colección.'));
        exit();
    }

    if ($op === 'delete_photo') {
        $photoId = isset($_POST['photo_id']) && is_numeric($_POST['photo_id']) ? (int) $_POST['photo_id'] : 0;
        if ($photoId <= 0) {
            header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Fotografía no válida.'));
            exit();
        }
        $find = $pdo->prepare('SELECT id, imagen FROM galeria_coleccion WHERE id = :pid AND coleccion = :cid LIMIT 1');
        $find->execute([':pid' => $photoId, ':cid' => $collectionId]);
        $photo = $find->fetch(PDO::FETCH_ASSOC);

        if (!$photo) {
            header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('No se encontró la fotografía.'));
            exit();
        }

        $pdo->beginTransaction();
        $del = $pdo->prepare('DELETE FROM galeria_coleccion WHERE id = :pid AND coleccion = :cid');
        $del->execute([':pid' => $photoId, ':cid' => $collectionId]);

        $prefix = '/videogame_collection/resources/uploads/';
        if (!empty($photo['imagen']) && strpos($photo['imagen'], $prefix) === 0) {
            $resourcesDir = (defined('ROOT') && defined('RESOURCES'))
                ? ROOT . RESOURCES
                : dirname(__DIR__) . '/resources/';
            $diskPath = $resourcesDir . 'uploads/' . basename($photo['imagen']);
            if (is_file($diskPath) && !unlink($diskPath)) {
                $pdo->rollBack();
                header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('No se pudo eliminar el archivo de imagen en el servidor.'));
                exit();
            }
        }
        $pdo->commit();

        header('Location: ' . $redirectUrl . '?result=ok&msg=' . urlencode('Fotografía eliminada.'));
        exit();
    }

    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Operación no válida.'));
    exit();
} catch (Exception $e) {
    if ($conn !== null && $conn->returnConnection()->inTransaction()) {
        $conn->returnConnection()->rollBack();
    }
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode($e->getMessage()));
    exit();
} finally {
    if ($conn !== null) {
        $conn->close();
    }
}
?>