<?php
require_once(dirname(__DIR__) . '/config/auth_guard.php');
require_once(ROOT . MODELS . 'Mailer.php');

$fallbackUrl = BASE_URL;
requirePost($fallbackUrl);

$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $email === '' || $message === '') {
    header('Location: ' . $fallbackUrl . '?result=error&msg=' . urlencode('Todos los campos son obligatorios.'));
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ' . $fallbackUrl . '?result=error&msg=' . urlencode('Correo electrónico no válido.'));
    exit();
}

$conn = null;
try {
    $senderId = isLoggedIn() ? (int) $_SESSION['user_id'] : null;

    $conn = new Connection();
    $conn->connect();
    $stmt = $conn->prepare('
        INSERT INTO mensajes (remitente_id, remitente_nombre, remitente_email, destinatario_id, asunto, mensaje)
        VALUES (:sender_id, :sender_name, :sender_email, NULL, :subject, :body)
    ');
    $subject = 'Nuevo mensaje de contacto';
    $stmt->bindValue(':sender_id', $senderId, $senderId !== null ? PDO::PARAM_INT : PDO::PARAM_NULL);
    $stmt->bindValue(':sender_name', $name, PDO::PARAM_STR);
    $stmt->bindValue(':sender_email', $email, PDO::PARAM_STR);
    $stmt->bindValue(':subject', $subject, PDO::PARAM_STR);
    $stmt->bindValue(':body', $message, PDO::PARAM_STR);
    $stmt->execute();

    $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safeMessage = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));

    $mailer = new Mailer();
    $body = "Nombre: {$safeName}<br>Correo electrónico: {$safeEmail}<br>Mensaje:<br>{$safeMessage}";
    $altBody = "Nombre: {$name}\nCorreo electrónico: {$email}\nMensaje:\n{$message}";
    $mailer->sendMail(ADMIN_EMAIL, $subject, $body, $altBody);

    $success = 'Gracias por tu mensaje. Nos pondremos en contacto contigo pronto.';
    header('Location: ' . $fallbackUrl . '?result=ok&msg=' . urlencode($success));
    exit();
} catch (Exception $e) {
    error_log('[' . date('Y-m-d H:i:s') . '] contact error: ' . $e->getMessage() . PHP_EOL, 3, LOGS . 'errors.log');
    header('Location: ' . $fallbackUrl . '?result=error&msg=' . urlencode('No se pudo enviar el mensaje. Inténtalo de nuevo más tarde.'));
    exit();
} finally {
    if ($conn !== null) {
        $conn->close();
    }
}