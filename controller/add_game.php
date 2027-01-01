<?php
require_once(dirname(__DIR__) . '/config/auth_guard.php');

$redirectUrl = '/videogame_collection/resources/views/collections/view_collection.php';
requireLogin('Debes iniciar sesión.');
requirePost($redirectUrl);

if (!isCollectionEditActive()) {
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Activa el modo edición (lápiz) para añadir juegos.'));
    exit();
}

$gameId = isset($_POST['id']) && is_numeric($_POST['id'])
    ? (int) $_POST['id']
    : (isset($_POST['game_id']) && is_numeric($_POST['game_id']) ? (int) $_POST['game_id'] : 0);

if ($gameId <= 0) {
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('ID de juego inválido.'));
    exit();
}

$conn = null;
try {
    $userId = (int) $_SESSION['user_id'];
    $conn = new Connection();
    $conn->connect();
    $pdo = $conn->returnConnection();

    $stmtCollection = $pdo->prepare('SELECT id FROM colecciones WHERE usuario = :user_id LIMIT 1');
    $stmtCollection->bindParam(':user_id', $userId, PDO::PARAM_INT);
    $stmtCollection->execute();
    $collection = $stmtCollection->fetch(PDO::FETCH_ASSOC);

    if (!$collection) {
        header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('No se encontró la colección del usuario.'));
        exit();
    }

    $collectionId = (int) $collection['id'];

    $stmtCheck = $pdo->prepare('SELECT 1 FROM coleccion_juegos WHERE coleccion = :coleccion AND juego = :juego LIMIT 1');
    $stmtCheck->execute([':coleccion' => $collectionId, ':juego' => $gameId]);
    if ($stmtCheck->fetch()) {
        header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Ese juego ya está en tu colección.'));
        exit();
    }

    $stmtInsert = $pdo->prepare('INSERT INTO coleccion_juegos (coleccion, juego) VALUES (:coleccion, :juego)');
    $stmtInsert->bindParam(':coleccion', $collectionId, PDO::PARAM_INT);
    $stmtInsert->bindParam(':juego', $gameId, PDO::PARAM_INT);
    $stmtInsert->execute();

    header('Location: ' . $redirectUrl . '?result=ok&msg=' . urlencode('Juego registrado con éxito.'));
    exit();
} catch (PDOException $e) {
    $log = '[' . date('Y-m-d H:i:s') . '] Error en add_game: ' . $e->getMessage() . PHP_EOL;
    error_log($log, 3, LOGS . 'errors.log');
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Ha ocurrido un error. Por favor, inténtelo de nuevo más tarde.'));
    exit();
} finally {
    if ($conn !== null) {
        $conn->close();
    }
}