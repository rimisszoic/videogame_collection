<?php
require_once(ROOT . MODELS . 'Connection.php');

class Gallery
{
    private ?Connection $conn = null;

    public function addPicture(int $collectionId, int $gameId, string $imagePath, string $description = ''): bool
    {
        try {
            $this->conn = new Connection();
            $this->conn->connect();
            $pdo = $this->conn->returnConnection();

            $desc = $description !== '' ? $description : null;
            $stmt = $pdo->prepare('
                INSERT INTO galeria_coleccion (coleccion, juego, imagen, descripcion)
                VALUES (:coleccion, :juego, :imagen, :descripcion)
            ');
            $stmt->bindParam(':coleccion', $collectionId, PDO::PARAM_INT);
            $stmt->bindParam(':juego', $gameId, PDO::PARAM_INT);
            $stmt->bindParam(':imagen', $imagePath, PDO::PARAM_STR);
            $stmt->bindValue(':descripcion', $desc, $desc !== null ? PDO::PARAM_STR : PDO::PARAM_NULL);

            return $stmt->execute();
        } catch (Exception $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] Gallery::addPicture error: ' . $e->getMessage() . PHP_EOL, 3, LOGS . 'errors.log');
            return false;
        } finally {
            if ($this->conn !== null) {
                $this->conn->close();
                $this->conn = null;
            }
        }
    }

    public function getPicturesByCollectionGroupedByGame(int $collectionId): array
    {
        try {
            $this->conn = new Connection();
            $this->conn->connect();
            $pdo = $this->conn->returnConnection();

            $stmt = $pdo->prepare('
                SELECT id, juego, imagen, descripcion, creado_en
                FROM galeria_coleccion
                WHERE coleccion = :coleccion
                ORDER BY id DESC
            ');
            $stmt->bindParam(':coleccion', $collectionId, PDO::PARAM_INT);
            $stmt->execute();

            $grouped = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $gameId = (int) $row['juego'];
                $grouped[$gameId][] = [
                    'id' => (int) $row['id'],
                    'imagen' => $row['imagen'],
                    'descripcion' => $row['descripcion'],
                    'creado_en' => $row['creado_en'],
                ];
            }

            return $grouped;
        } catch (Exception $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] Gallery::getPicturesByCollectionGroupedByGame error: ' . $e->getMessage() . PHP_EOL, 3, LOGS . 'errors.log');
            return [];
        } finally {
            if ($this->conn !== null) {
                $this->conn->close();
                $this->conn = null;
            }
        }
    }
}