<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(dirname(__DIR__) . '/config/const.php');
$conectionFile = (defined('ROOT') && defined('MODELS')) ? ROOT . MODELS . 'Connection.php' : dirname(__DIR__) . '/model/Connection.php';
require_once($conectionFile);

class Collection
{
    private int $userId;
    private string $username;
    private array $collections;
    private int $numberOfGames;

    public function __construct(int $userId = 0, string $username = '', array $collections = [], int $numberOfGames = 0)
    {
        $this->userId = $userId;
        $this->username = $username;
        $this->collections = $collections;
        $this->numberOfGames = $numberOfGames;
    }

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

    public function getCollections(): void
    {
        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            if (!($pdo instanceof PDO)) {
                throw new RuntimeException('No se pudo obtener la instancia PDO.');
            }

            $stmt = $pdo->prepare('
                SELECT c.id, c.usuario, u.nombre_usuario, COUNT(cj.juego) AS numero_juegos
                FROM colecciones c
                INNER JOIN usuarios u ON c.usuario = u.id
                LEFT JOIN coleccion_juegos cj ON c.id = cj.coleccion
                GROUP BY c.id, c.usuario, u.nombre_usuario
            ');
            $stmt->execute();

            $this->collections = [];
            while ($collectionData = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->collections[] = [
                    'userId' => (int) $collectionData['usuario'],
                    'username' => (string) $collectionData['nombre_usuario'],
                    'numberOfGames' => (int) $collectionData['numero_juegos'],
                ];
            }
        } catch (Exception $e) {
            $this->logError('Collection::getCollections', $e);
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }

    public function renderCollections(): void
    {
        if (empty($this->collections)) {
            echo '
            <div class="d-flex justify-content-center align-items-center" style="height: 80vh;">
                <div class="card text-center" style="width: 18rem;">
                    <div class="card-body">
                        <h5 class="card-title">Sin Colecciones</h5>
                        <p class="card-text">No hay colecciones disponibles en este momento. ¡Crea una nueva colección para empezar a añadir juegos!</p>
                    </div>
                </div>
            </div>';
            return;
        }

        echo '<div class="row row-cols-1 row-cols-md-3 g-4">';
        foreach ($this->collections as $collection) {
            $safeUsername = htmlspecialchars((string) $collection['username'], ENT_QUOTES, 'UTF-8');
            $gameCount = (int) $collection['numberOfGames'];
            $userId = (int) $collection['userId'];
            $collectionRoute = htmlspecialchars(VIEWS . 'collections/view_collection.php?user=' . $userId, ENT_QUOTES, 'UTF-8');

            echo '<div class="col">';
            echo '<div class="card h-100">';
            echo '<div class="card-img-top" style="background-image: url(\'/videogame_collection/resources/uploads/collection_back.png\'); height: 200px; background-size: cover;"></div>';
            echo '<div class="card-body">';
            echo '<h5 class="card-title">' . $safeUsername . '</h5>';
            echo '<p class="card-text">Número de juegos: ' . $gameCount . '</p>';
            echo '<a href="' . $collectionRoute . '" class="btn btn-primary">Ver Colección</a>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }
        echo '</div>';
    }

    public function getCollectionByUserId(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $stmt = $pdo->prepare('
                SELECT c.id AS collection_id, c.usuario AS user_id, u.nombre_usuario AS username
                FROM colecciones c
                INNER JOIN usuarios u ON c.usuario = u.id
                WHERE c.usuario = :user_id
                LIMIT 1
            ');
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return null;
            }

            return [
                'collectionId' => (int) $row['collection_id'],
                'userId' => (int) $row['user_id'],
                'username' => (string) $row['username'],
            ];
        } catch (Exception $e) {
            $this->logError('Collection::getCollectionByUserId', $e);
            return null;
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }

    public function getPlatformsWithCounts(): array
    {
        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $stmt = $pdo->query('
                SELECT p.id, p.nombre, COUNT(j.id) AS total_juegos
                FROM plataformas p
                LEFT JOIN juegos j ON j.plataforma = p.id
                GROUP BY p.id, p.nombre
                ORDER BY p.nombre ASC
            ');

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            $this->logError('Collection::getPlatformsWithCounts', $e);
            return [];
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }

    public function getGenres(): array
    {
        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $stmt = $pdo->query('
                SELECT id, nombre
                FROM generos
                ORDER BY nombre ASC
            ');

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            $this->logError('Collection::getGenres', $e);
            return [];
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }

    public function filterGames(?int $ownerId, ?int $platformId, ?int $genreId, string $search = ''): array
    {
        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $params = [];

            if ($ownerId !== null && $ownerId > 0) {
                $sql = '
                    SELECT
                        j.id,
                        j.nombre AS juego,
                        j.portada,
                        j.fecha_lanzamiento,
                        p.nombre AS plataforma,
                        g.nombre AS genero
                    FROM coleccion_juegos cj
                    INNER JOIN colecciones c ON cj.coleccion = c.id
                    INNER JOIN juegos j ON cj.juego = j.id
                    INNER JOIN plataformas p ON j.plataforma = p.id
                    INNER JOIN generos g ON j.genero = g.id
                    WHERE c.usuario = :owner_id
                ';
                $params[':owner_id'] = $ownerId;
            } else {
                $sql = '
                    SELECT
                        j.id,
                        j.nombre AS juego,
                        j.portada,
                        j.fecha_lanzamiento,
                        p.nombre AS plataforma,
                        g.nombre AS genero
                    FROM juegos j
                    INNER JOIN plataformas p ON j.plataforma = p.id
                    INNER JOIN generos g ON j.genero = g.id
                    WHERE 1 = 1
                ';
            }

            if ($platformId !== null && $platformId > 0) {
                $sql .= ' AND j.plataforma = :platform_id';
                $params[':platform_id'] = $platformId;
            }

            if ($genreId !== null && $genreId > 0) {
                $sql .= ' AND j.genero = :genre_id';
                $params[':genre_id'] = $genreId;
            }

            $cleanSearch = trim($search);
            if ($cleanSearch !== '') {
                $sql .= ' AND (j.nombre LIKE :search OR p.nombre LIKE :search OR g.nombre LIKE :search)';
                $params[':search'] = '%' . $cleanSearch . '%';
            }

            $sql .= ' ORDER BY j.nombre ASC';

            $stmt = $pdo->prepare($sql);
            foreach ($params as $key => $val) {
                $type = is_int($val) ? PDO::PARAM_INT : PDO::PARAM_STR;
                $stmt->bindValue($key, $val, $type);
            }
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Exception $e) {
            $this->logError('Collection::filterGames', $e);
            return [];
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }
}