<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedFooter = function_exists('isLoggedIn') ? isLoggedIn() : !empty($_SESSION['user_id']);
$routerUrlFooter = defined('ROUTER') ? ROUTER : '/videogame_collection/router.php';
$dobInvalidCookie = isset($_COOKIE['dob_invalid']);
$maxDobDate = date('Y-m-d', strtotime('-14 years'));
?>

<?php if (!$isLoggedFooter): ?>
    <!-- Login Modal -->
    <div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="loginModalLabel">Iniciar Sesión</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <form action="<?php echo htmlspecialchars($routerUrlFooter, ENT_QUOTES, 'UTF-8'); ?>" method="post">
                        <div class="mb-3">
                            <label for="loginNick" class="form-label">Nick</label>
                            <input type="text" class="form-control" id="loginNick" name="nick" required aria-label="Nombre de usuario">
                            <div id="loginNickHelp" class="form-text"></div>
                        </div>
                        <div class="mb-3">
                            <label for="loginPassword" class="form-label">Contraseña</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="loginPassword" name="password" required aria-label="Contraseña" onpaste="return false">
                                <button class="btn btn-outline-secondary password-toggle-icon" type="button" id="loginPasswordToggle" aria-label="Mostrar contraseña">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                            <div id="loginPasswordHelp" class="form-text"></div>
                        </div>
                        <input type="hidden" name="action" value="login">
                        <button type="submit" class="btn btn-primary">Iniciar Sesión</button>
                    </form>
                    <div class="text-center mt-3">
                        <p class="mb-0">¿No tienes cuenta? <a href="#" data-bs-toggle="modal" data-bs-target="#registerModal">Regístrate aquí</a></p>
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
                    <form action="<?php echo htmlspecialchars($routerUrlFooter, ENT_QUOTES, 'UTF-8'); ?>" method="post" <?php if ($dobInvalidCookie) echo 'onsubmit="return false"'; ?>>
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
                            <input type="date" class="form-control" id="registerDob" name="dob" required aria-label="Fecha de nacimiento" max="<?php echo $maxDobDate; ?>">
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
                                <button class="btn btn-outline-secondary password-toggle-icon" type="button" id="registerPasswordToggle" aria-label="Mostrar contraseña">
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
                                <button class="btn btn-outline-secondary password-toggle-icon" type="button" id="confirmPasswordToggle" aria-label="Mostrar contraseña">
                                    <i class="fa fa-eye"></i>
                                </button>
                            </div>
                            <div id="confirmPasswordHelp" class="form-text"></div>
                        </div>
                        <input type="hidden" name="action" value="register">
                        <button type="submit" class="btn btn-primary">Registrarse</button>
                    </form>
                    <div class="text-center mt-3">
                        <p class="mb-0">¿Ya tienes cuenta? <a href="#" data-bs-toggle="modal" data-bs-target="#loginModal">Inicia sesión aquí</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script src="/videogame_collection/<?php echo BOOTSTRAP; ?>js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    // 1. Toast SweetAlert2 leyendo ?result=...&msg=... de GET y limpiando URL
    const params = new URLSearchParams(window.location.search);
    const result = params.get('result');
    const msg = params.get('msg');

    if (result && msg) {
        const isOk = result === 'ok' || result === 'success';
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: isOk ? 'success' : 'error',
            title: msg,
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true
        });
        params.delete('result');
        params.delete('msg');
        const cleanUrl = window.location.pathname + (params.toString() ? '?' + params.toString() : '');
        window.history.replaceState({}, document.title, cleanUrl);
    }

    // 2. Confirmación SweetAlert2 reutilizable para cualquier formulario con data-confirm
    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', (e) => {
            if (form.dataset.confirmed === 'true') return;
            e.preventDefault();
            Swal.fire({
                title: form.dataset.confirmTitle || '¿Estás seguro?',
                text: form.dataset.confirm,
                icon: form.dataset.confirmIcon || 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: form.dataset.confirmBtn || 'Sí, continuar',
                cancelButtonText: 'Cancelar',
                reverseButtons: true
            }).then((res) => {
                if (res.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
            });
        });
    });

    // 3. Filtro instantáneo en tarjetas .game-card-item
    const quickSearch = document.getElementById('quickCollectionSearch');
    const gameCards = document.querySelectorAll('.game-card-item');
    const emptyFilterMsg = document.getElementById('emptyFilterMsg');
    if (quickSearch && gameCards.length > 0) {
        quickSearch.addEventListener('input', () => {
            const term = quickSearch.value.trim().toLowerCase();
            let visible = 0;
            gameCards.forEach(card => {
                const match = (card.dataset.search || '').toLowerCase().includes(term);
                card.style.display = match ? '' : 'none';
                if (match) visible++;
            });
            if (emptyFilterMsg) emptyFilterMsg.classList.toggle('d-none', visible > 0);
        });
    }

    // 4. Previsualización inmediata de imagen al seleccionar archivo
    document.querySelectorAll('input[type="file"][data-preview-target]').forEach(input => {
        input.addEventListener('change', () => {
            const target = document.querySelector(input.dataset.previewTarget);
            if (!target || !input.files || !input.files[0]) return;
            const reader = new FileReader();
            reader.onload = e => {
                target.src = e.target.result;
                target.style.display = 'block';
            };
            reader.readAsDataURL(input.files[0]);
        });
    });

    // 5. Evitar doble envío en formularios (excepto los que usan data-confirm antes de confirmar)
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', () => {
            if (form.dataset.confirm && form.dataset.confirmed !== 'true') return;
            const btn = form.querySelector('button[type="submit"]');
            if (btn && !btn.dataset.noLock) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Procesando...';
            }
        });
    });
});
</script>
</body>
</html>