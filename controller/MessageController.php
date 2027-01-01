<?php
require_once(ROOT . 'config/auth_guard.php');

class MessageController
{
    public function inbox(): void
    {
        requireLogin();
        $currentUserId = (int) $_SESSION['user_id'];
        $conn = null;
        $received = [];
        $sent = [];
        $users = [];

        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $stmtUsers = $pdo->prepare('SELECT id, nombre_usuario FROM usuarios WHERE id != :uid ORDER BY nombre_usuario ASC');
            $stmtUsers->execute([':uid' => $currentUserId]);
            $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);

            $stmtRecv = $pdo->prepare('
                SELECT m.id, m.remitente_nombre, m.asunto, m.mensaje, m.creado_en
                FROM mensajes m
                WHERE m.destinatario_id = :uid
                ORDER BY m.creado_en DESC
            ');
            $stmtRecv->execute([':uid' => $currentUserId]);
            $received = $stmtRecv->fetchAll(PDO::FETCH_ASSOC);

            $stmtSent = $pdo->prepare('
                SELECT m.id, u.nombre_usuario AS destinatario_nick, m.asunto, m.mensaje, m.creado_en
                FROM mensajes m
                LEFT JOIN usuarios u ON m.destinatario_id = u.id
                WHERE m.remitente_id = :uid
                ORDER BY m.creado_en DESC
            ');
            $stmtSent->execute([':uid' => $currentUserId]);
            $sent = $stmtSent->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] MessageController::inbox error: ' . $e->getMessage() . PHP_EOL, 3, LOGS . 'errors.log');
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }

        $messagesView = ROOT . VIEWS . 'messages.php';
        if (is_file($messagesView)) {
            require_once($messagesView);
        } else {
            header('Location: ' . BASE_URL . '?result=ok&msg=' . urlencode('Bandeja cargada (' . count($received) . ' recibidos).'));
            exit();
        }
    }

    public function send(): void
    {
        requireLogin();
        requirePost(ROUTER . '?action=messages');

        $redirectUrl = ROUTER . '?action=messages';
        $senderId = (int) $_SESSION['user_id'];
        $senderNick = (string) ($_SESSION['user_nick'] ?? 'Usuario');
        $recipientId = isset($_POST['recipient_id']) && is_numeric($_POST['recipient_id']) ? (int) $_POST['recipient_id'] : 0;
        $subject = trim($_POST['subject'] ?? '');
        $body = trim($_POST['message'] ?? '');

        if ($recipientId <= 0 || $subject === '' || $body === '') {
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('Completa destinatario, asunto y mensaje.'));
            exit();
        }

        $conn = null;
        try {
            $conn = new Connection();
            $conn->connect();
            $pdo = $conn->returnConnection();

            $stmtCheck = $pdo->prepare('SELECT id FROM usuarios WHERE id = :id LIMIT 1');
            $stmtCheck->execute([':id' => $recipientId]);
            if (!$stmtCheck->fetch()) {
                header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('El destinatario no existe.'));
                exit();
            }

            $stmt = $pdo->prepare('
                INSERT INTO mensajes (remitente_id, remitente_nombre, remitente_email, destinatario_id, asunto, mensaje)
                VALUES (:remitente_id, :remitente_nombre, NULL, :destinatario_id, :asunto, :mensaje)
            ');
            $stmt->execute([
                ':remitente_id' => $senderId,
                ':remitente_nombre' => $senderNick,
                ':destinatario_id' => $recipientId,
                ':asunto' => $subject,
                ':mensaje' => $body,
            ]);

            header('Location: ' . $redirectUrl . '&result=ok&msg=' . urlencode('Mensaje enviado.'));
            exit();
        } catch (Exception $e) {
            error_log('[' . date('Y-m-d H:i:s') . '] MessageController::send error: ' . $e->getMessage() . PHP_EOL, 3, LOGS . 'errors.log');
            header('Location: ' . $redirectUrl . '&result=error&msg=' . urlencode('No se pudo enviar el mensaje.'));
            exit();
        } finally {
            if ($conn !== null) {
                $conn->close();
            }
        }
    }
}