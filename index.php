<?php
$pageTitle = 'Game Archive';
require_once(__DIR__ . '/config/auth_guard.php');
require_once(__DIR__ . '/resources/views/partials/header.php');

$isLogged = isLoggedIn();
$dobInvalidCookie = isset($_COOKIE['dob_invalid']);
?>

<!-- Main Content -->
<main class="container-fluid mt-5">
    <div class="row">
        <!-- Section: Welcome Message -->
        <div class="col-12 text-center mb-4">
            <h1>Bienvenido a Game Archive</h1>
            <p>Tu destino definitivo para coleccionar, descubrir y compartir videojuegos. Aquí, podrás explorar una vasta colección de juegos, desde clásicos retro hasta las últimas novedades, en múltiples plataformas.</p>
        </div>

        <!-- Section: Features -->
        <div class="col-12">
            <h2 class="text-center mb-4">Características Principales</h2>
            <div class="row text-center">
                <div class="col-md-4 mb-4">
                    <i class="fa fa-gamepad fa-3x" aria-hidden="true"></i>
                    <h3>Explora</h3>
                    <p>Descubre una amplia variedad de juegos organizados por género, plataforma y fecha de lanzamiento.</p>
                </div>
                <div class="col-md-4 mb-4">
                    <i class="fa fa-star fa-3x" aria-hidden="true"></i>
                    <h3>Valora</h3>
                    <p>Valora y comenta tus juegos favoritos para ayudar a otros usuarios a descubrir nuevas joyas.</p>
                </div>
                <div class="col-md-4 mb-4">
                    <i class="fa fa-users fa-3x" aria-hidden="true"></i>
                    <h3>Comparte</h3>
                    <p>Crea tu propia colección y compártela con la comunidad. Conecta con otros apasionados de los videojuegos.</p>
                </div>
            </div>
        </div>

        <!-- Section: Join the Community -->
        <div class="col-12 text-center mt-5">
            <h2>Únete a la Comunidad</h2>
            <p>Regístrate hoy y empieza a construir tu colección personal de videojuegos.</p>
            <?php if ($isLogged): ?>
                <form action="/videogame_collection/controller/select_collection.php" method="POST" class="d-inline">
                    <input type="hidden" name="owner_id" value="<?php echo (int) $_SESSION['user_id']; ?>">
                    <button type="submit" class="btn btn-primary">Ir a mi colección</button>
                </form>
            <?php else: ?>
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#registerModal">Regístrate</button>
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Login Modal -->
<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="loginModalLabel">Iniciar Sesión</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form action="<?php echo ROUTER; ?>" method="POST">
                    <div class="mb-3">
                        <label for="loginNick" class="form-label">Nick</label>
                        <input type="text" class="form-control" id="loginNick" name="nick" required aria-label="Nombre de usuario">
                        <div id="loginNickHelp" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label for="loginPassword" class="form-label">Contraseña</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="loginPassword" name="password" required aria-label="Contraseña" onpaste="return false">
                            <button class="btn btn-outline-secondary password-toggle-icon" type="button" id="loginPasswordToggle" aria-label="Mostrar contraseña" data-no-lock="1">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                        <div id="loginPasswordHelp" class="form-text"></div>
                    </div>
                    <input type="hidden" name="action" value="login">
                    <button type="submit" class="btn btn-primary">Iniciar Sesión</button>
                </form>
                <div class="text-center mt-3">
                    <p>¿No tienes cuenta? <a href="#" data-bs-toggle="modal" data-bs-target="#registerModal">Regístrate aquí</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Register Modal -->
<div class="modal fade" id="registerModal" tabindex="-1" aria-labelledby="registerModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="registerModalLabel">Registrarse</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <form action="<?php echo ROUTER; ?>" method="POST" <?php if ($dobInvalidCookie) echo 'onsubmit="return false"'; ?>>
                    <div class="mb-3">
                        <label for="registerName" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="registerName" name="name" required aria-label="Nombre">
                        <div id="registerNameHelp" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label for="registerNick" class="form-label">Nick</label>
                        <input type="text" class="form-control" id="registerNick" name="nick" required aria-label="Nombre de usuario">
                        <div id="registerNickHelp" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label for="registerDob" class="form-label">Fecha de Nacimiento</label>
                        <input type="date" class="form-control" id="registerDob" name="dob" required aria-label="Fecha de nacimiento" max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>">
                        <div id="registerDobHelp" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label for="registerEmail" class="form-label">Correo electrónico</label>
                        <input type="email" class="form-control" id="registerEmail" name="email" required aria-label="Correo electrónico">
                        <div id="registerEmailHelp" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label for="registerPassword" class="form-label">Contraseña</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="registerPassword" name="registerPassword" required aria-label="Contraseña" onpaste="return false">
                            <button class="btn btn-outline-secondary password-toggle-icon" type="button" id="registerPasswordToggle" aria-label="Mostrar contraseña" data-no-lock="1">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength mb-3">
                            <div class="strength-bar"></div>
                            <div class="strength-text"></div>
                        </div>
                        <div class="pswd_info">
                            <div class="notify error">La contraseña debe cumplir los siguientes requisitos:</div>
                            <ul>
                                <li id="letter" class="invalid">Al menos <strong>una letra</strong></li>
                                <li id="capital" class="invalid">Al menos <strong>una letra mayúscula</strong></li>
                                <li id="number" class="invalid">Al menos <strong>un número</strong></li>
                                <li id="length" class="invalid">Al menos <strong>8 caracteres</strong></li>
                                <li id="match" class="invalid">Las contraseñas <strong>deben coincidir</strong></li>
                                <li id="blank" class="invalid">Las contraseñas <strong>no deben tener espacios</strong></li>
                            </ul>
                        </div>
                        <div id="registerPasswordHelp" class="form-text"></div>
                    </div>
                    <div class="mb-3">
                        <label for="confirmPassword" class="form-label">Confirmar contraseña</label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" required aria-label="Confirmar contraseña" onpaste="return false">
                            <button class="btn btn-outline-secondary password-toggle-icon" type="button" id="confirmPasswordToggle" aria-label="Mostrar contraseña" data-no-lock="1">
                                <i class="fa fa-eye"></i>
                            </button>
                        </div>
                        <div id="confirmPasswordHelp" class="form-text"></div>
                    </div>
                    <input type="hidden" name="action" value="register">
                    <button type="submit" class="btn btn-primary">Registrarse</button>
                </form>
                <div class="text-center mt-3">
                    <p>¿Ya tienes cuenta? <a href="#" data-bs-toggle="modal" data-bs-target="#loginModal">Inicia sesión aquí</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo JS; ?>jquery/jquery-3.7.1.min.js"></script>
<script src="<?php echo JS; ?>passwords.js"></script>

<?php require_once(__DIR__ . '/resources/views/partials/footer.php'); ?>