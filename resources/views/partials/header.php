<?php
if(session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(dirname(__DIR__, 3) . '/config/const.php');
require_once(dirname(__DIR__, 3) . '/config/auth_guard.php');

$pageTitle = $pageTitle ?? 'Game Archive';
$isLogged = isLoggedIn();
$isAdminUser = $isLogged ? isAdmin() : false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="/videogame_collection/<?php echo BOOTSTRAP; ?>css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="/videogame_collection/<?php echo CSS; ?>custom-ux.css">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?php echo BASE_URL; ?>">
            <i class="fa fa-gamepad text-primary"></i> Game Archive
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#gaNavbar" aria-expanded="false" aria-label="Menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse justify-content-between" id="gaNavbar">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?php echo BASE_URL; ?>">Inicio</a></li>
                <li class="nav-item"><a class="nav-link" href="/videogame_collection/collections.php">Colecciones</a></li>
                <li class="nav-item"><a class="nav-link" href="/videogame_collection/resources/views/contact.php">Contacto</a></li>
                <?php if ($isLogged): ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo ROUTER; ?>?action=messages">Mensajes</a></li>
                <?php endif; ?>
                <?php if ($isAdminUser): ?>
                    <li class="nav-item"><a class="nav-link text-danger fw-semibold" href="<?php echo ROUTER; ?>?action=admin-panel">Admin</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav">
                <?php if ($isLogged): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle fw-semibold" href="#" id="gaUserDrop" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa fa-user-circle"></i> <?php echo htmlspecialchars(ucfirst($_SESSION['user_nick'] ?? 'Usuario'), ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="gaUserDrop">
                            <li><a class="dropdown-item" href="<?php echo ROUTER; ?>?action=user-profile"><i class="fa fa-user"></i> Perfil</a></li>
                            <li>
                                <form action="/videogame_collection/controller/select_collection.php" method="POST" class="d-inline">
                                    <input type="hidden" name="owner_id" value="<?php echo (int) $_SESSION['user_id']; ?>">
                                    <button type="submit" class="dropdown-item"><i class="fa fa-folder"></i> Mi Colección</button>
                                </form>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?php echo ROUTER; ?>?action=logout"><i class="fa fa-sign-out"></i> Cerrar Sesión</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="<?php echo BASE_URL; ?>" data-bs-toggle="modal" data-bs-target="#loginModal" class="btn btn-success btn-sm">Entrar / Registro</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>