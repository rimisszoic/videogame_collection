<?php
require_once(ROOT . 'config/auth_guard.php');

class AdminController
{
    private function logError(string $context, Exception $e): void
    {
        if (defined('LOGS') && is_dir(LOGS)) {
            @error_log(
                '[' . date('Y-m-d H:i:s') . '] ' . $context . ': ' . $e->getMessage() . PHP_EOL,
                3,
                LOGS . 'errors.log'
            );
        }
    }

    public function dashboard(): void
    {
        requireAdmin();
        $conn = null;
        $games = [];
        $users = [];

        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $stmtGames = $pdo->query('
                SELECT j.id, j.nombre, j.fecha_lanzamiento, p.nombre AS plataforma_nombre, g.nombre AS genero_nombre
                FROM juegos j
                INNER JOIN plataformas p ON j.plataforma = p.id
                INNER JOIN generos g ON j.genero = g.id
                ORDER BY j.id DESC
            ');
            $games = $stmtGames->fetchAll(PDO::FETCH_ASSOC);

            $stmtUsers = $pdo->query('
                SELECT u.id, u.nombre_usuario, u.nombre_completo, u.email, u.ultimo_acceso, r.nombre AS rol_nombre
                FROM usuarios u
                INNER JOIN roles r ON u.rol = r.id
                ORDER BY u.id ASC
            ');
            $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            $this->logError('AdminController::dashboard', $e);
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }

        $panelView = ROOT . VIEWS . 'admin_panel.php';
        if (is_file($panelView)) {
            require_once($panelView);
        } else {
            header('Location: ' . BASE_URL . '?result=ok&msg=' . urlencode('Panel de administración listo.'));
            exit();
        }
    }

    public function addPlatform(): void
    {
        requireAdmin();
        requirePost(ROUTER . '?action=admin-panel');

        $redirectUrl = ROUTER . '?action=admin-panel';
        $name = trim($_POST['platform_name'] ?? '');
        if ($name === '') {
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('Escribe un nombre de plataforma.'));
            exit();
        }

        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $stmt = $pdo->prepare('INSERT INTO plataformas (nombre) VALUES (:nombre)');
            $stmt->execute([':nombre' => $name]);

            header('Location: ' . $redirectUrl . '&result=ok&msg=' . urlencode('Plataforma añadida.'));
            exit();
        } catch (Exception $e) {
            $this->logError('AdminController::addPlatform', $e);
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('No se pudo añadir la plataforma.'));
            exit();
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }

    public function saveGame(): void
    {
        requireAdmin();
        requirePost(ROUTER . '?action=admin-panel');

        $redirectUrl = ROUTER . '?action=admin-panel';
        $gameId = isset($_POST['game_id']) && is_numeric($_POST['game_id']) ? (int) $_POST['game_id'] : 0;
        $name = trim($_POST['nombre'] ?? '');
        $genreId = isset($_POST['genero']) && is_numeric($_POST['genero']) ? (int) $_POST['genero'] : 0;
        $platformId = isset($_POST['plataforma']) && is_numeric($_POST['plataforma']) ? (int) $_POST['plataforma'] : 0;
        $releaseDate = trim($_POST['fecha_lanzamiento'] ?? '');
        $cover = trim($_POST['portada'] ?? '');

        if ($name === '' || $genreId <= 0 || $platformId <= 0 || $releaseDate === '') {
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('Completa los campos obligatorios del juego.'));
            exit();
        }

        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            if ($gameId > 0) {
                if ($cover !== '') {
                    $stmt = $pdo->prepare('
                        UPDATE juegos
                        SET nombre = :nombre, genero = :genero, plataforma = :plataforma, fecha_lanzamiento = :fecha, portada = :portada
                        WHERE id = :id
                    ');
                    $stmt->execute([
                        ':nombre' => $name,
                        ':genero' => $genreId,
                        ':plataforma' => $platformId,
                        ':fecha' => $releaseDate,
                        ':portada' => $cover,
                        ':id' => $gameId,
                    ]);
                } else {
                    $stmt = $pdo->prepare('
                        UPDATE juegos
                        SET nombre = :nombre, genero = :genero, plataforma = :plataforma, fecha_lanzamiento = :fecha
                        WHERE id = :id
                    ');
                    $stmt->execute([
                        ':nombre' => $name,
                        ':genero' => $genreId,
                        ':plataforma' => $platformId,
                        ':fecha' => $releaseDate,
                        ':id' => $gameId,
                    ]);
                }
                $msg = 'Videojuego actualizado.';
            } else {
                $stmt = $pdo->prepare('
                    INSERT INTO juegos (nombre, genero, plataforma, portada, fecha_lanzamiento)
                    VALUES (:nombre, :genero, :plataforma, :portada, :fecha)
                ');
                $stmt->execute([
                    ':nombre' => $name,
                    ':genero' => $genreId,
                    ':plataforma' => $platformId,
                    ':portada' => $cover !== '' ? $cover : '/videogame_collection/resources/uploads/default_cover.png',
                    ':fecha' => $releaseDate,
                ]);
                $msg = 'Videojuego creado.';
            }

            header('Location: ' . $redirectUrl . '&result=ok&msg=' . urlencode($msg));
            exit();
        } catch (Exception $e) {
            $this->logError('AdminController::saveGame', $e);
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('No se pudo guardar el videojuego.'));
            exit();
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }

    public function deleteGame(): void
    {
        requireAdmin();
        requirePost(ROUTER . '?action=admin-panel');

        $redirectUrl = ROUTER . '?action=admin-panel';
        $gameId = isset($_POST['game_id']) && is_numeric($_POST['game_id']) ? (int) $_POST['game_id'] : 0;
        if ($gameId <= 0) {
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('ID de juego no válido.'));
            exit();
        }

        $conn = null;
        $pdo = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM galeria_coleccion WHERE juego = :gid')->execute([':gid' => $gameId]);
            $pdo->prepare('DELETE FROM coleccion_juegos WHERE juego = :gid')->execute([':gid' => $gameId]);
            $pdo->prepare('DELETE FROM juegos WHERE id = :gid')->execute([':gid' => $gameId]);
            $pdo->commit();

            header('Location: ' . $redirectUrl . '&result=ok&msg=' . urlencode('Videojuego eliminado.'));
            exit();
        } catch (Exception $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $this->logError('AdminController::deleteGame', $e);
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('No se pudo eliminar el videojuego.'));
            exit();
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }

    public function updateUserAdmin(): void
    {
        requireAdmin();
        requirePost(ROUTER . '?action=admin-panel');

        $redirectUrl = ROUTER . '?action=admin-panel';
        $targetUserId = isset($_POST['target_user_id']) && is_numeric($_POST['target_user_id']) ? (int) $_POST['target_user_id'] : 0;
        $roleId = isset($_POST['rol']) && is_numeric($_POST['rol']) ? (int) $_POST['rol'] : 0;

        if ($targetUserId <= 0 || $roleId <= 0) {
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('Datos de usuario no válidos.'));
            exit();
        }

        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $stmt = $pdo->prepare('UPDATE usuarios SET rol = :rol WHERE id = :id');
            $stmt->execute([':rol' => $roleId, ':id' => $targetUserId]);

            header('Location: ' . $redirectUrl . '&result=ok&msg=' . urlencode('Rol de usuario actualizado.'));
            exit();
        } catch (Exception $e) {
            $this->logError('AdminController::updateUserAdmin', $e);
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('No se pudo actualizar el usuario.'));
            exit();
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }

    public function deleteUserAdmin(): void
    {
        requireAdmin();
        requirePost(ROUTER . '?action=admin-panel');

        $redirectUrl = ROUTER . '?action=admin-panel';
        $targetUserId = isset($_POST['target_user_id']) && is_numeric($_POST['target_user_id']) ? (int) $_POST['target_user_id'] : 0;
        $currentUserId = (int) ($_SESSION['user_id'] ?? 0);

        if ($targetUserId <= 0 || $targetUserId === $currentUserId) {
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('No puedes eliminar este usuario.'));
            exit();
        }

        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = :id');
            $stmt->execute([':id' => $targetUserId]);

            header('Location: ' . $redirectUrl . '&result=ok&msg=' . urlencode('Usuario eliminado.'));
            exit();
        } catch (Exception $e) {
            $this->logError('AdminController::deleteUserAdmin', $e);
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('No se pudo eliminar el usuario.'));
            exit();
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }
}