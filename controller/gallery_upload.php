<?php
require_once(dirname(__DIR__) . '/config/auth_guard.php');
require_once(ROOT . MODELS . 'Gallery.php');

$redirectUrl = '/videogame_collection/resources/views/collections/view_collection.php';
requireLogin('Debes iniciar sesión.');
requirePost($redirectUrl);

if (!isCollectionEditActive()) {
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Activa el modo edición (lápiz) para subir fotos.'));
    exit();
}

$userId = (int) $_SESSION['user_id'];
$gameId = isset($_POST['game_id']) && is_numeric($_POST['game_id']) ? (int) $_POST['game_id'] : 0;

if ($gameId <= 0 || !isset($_FILES['gallery_photo']) || $_FILES['gallery_photo']['error'] !== UPLOAD_ERR_OK) {
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Selecciona un videojuego y una fotografía válida.'));
    exit();
}

$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $_FILES['gallery_photo']['tmp_name']);
finfo_close($finfo);

if (!isset($allowed[$mime])) {
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('Formato de imagen no permitido.'));
    exit();
}

$conn = null;
try {
    $conn = new Connection();
    $conn->connect();
    $pdo = $conn->returnConnection();

    $stmt = $pdo->prepare('
        SELECT c.id AS collection_id
        FROM colecciones c
        INNER JOIN coleccion_juegos cj ON cj.coleccion = c.id
        WHERE c.usuario = :uid AND cj.juego = :gid
        LIMIT 1
    ');
    $stmt->execute([':uid' => $userId, ':gid' => $gameId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('El juego no pertenece a tu colección.'));
        exit();
    }

    $safeName = 'game_gallery_' . $userId . '_' . $gameId . '_' . uniqid('', true) . '.' . $allowed[$mime];
    if (!move_uploaded_file($_FILES['gallery_photo']['tmp_name'], RESOURCES . 'uploads/' . $safeName)) {
        header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode('No se pudo guardar la imagen.'));
        exit();
    }

    $publicPath = '/videogame_collection/resources/uploads/' . $safeName;
    $gallery = new Gallery();
    $ok = $gallery->addPicture((int) $row['collection_id'], $gameId, $publicPath, trim($_POST['description'] ?? ''));

    $msg = $ok ? 'Fotografía añadida al videojuego.' : 'No se pudo registrar la fotografía.';
    header('Location: ' . $redirectUrl . '?result=' . ($ok ? 'ok' : 'error') . '&msg=' . urlencode($msg));
    exit();
} catch (Exception $e) {
    header('Location: ' . $redirectUrl . '?result=error&msg=' . urlencode($e->getMessage()));
    exit();
} finally {
    if ($conn !== null) {
        $conn->close();
    }
}
?>