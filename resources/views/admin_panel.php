<?php
$pageTitle = 'Panel de Administración - Game Archive';
require_once(dirname(__DIR__) . '/partials/header.php');
?>
<div class="container py-4">
    <h1 class="h3 mb-4"><i class="fa fa-shield text-danger"></i> Panel de Administración</h1>

    <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active" id="tab-games-btn" data-bs-toggle="tab" data-bs-target="#tab-games" type="button" role="tab">Plataformas y Juegos</button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link" id="tab-users-btn" data-bs-toggle="tab" data-bs-target="#tab-users" type="button" role="tab">Usuarios</button>
        </li>
    </ul>

    <div class="tab-content">
        <!-- Pestaña 1: Plataformas y Juegos -->
        <div class="tab-pane fade show active" id="tab-games" role="tabpanel">
            <div class="card ga-card mb-4">
                <div class="card-body">
                    <form action="<?php echo ROUTER; ?>" method="POST" class="row g-2 align-items-center">
                        <input type="hidden" name="action" value="add-platform">
                        <div class="col-md-8">
                            <input type="text" name="platform_name" class="form-control" placeholder="Nueva plataforma (ej. Dreamcast)" required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-secondary w-100">Añadir plataforma</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="ga-table-scroll">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Juego</th>
                            <th>Plataforma</th>
                            <th>Género</th>
                            <th>Lanzamiento</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($games as $game): ?>
                            <tr>
                                <td><?php echo (int) $game['id']; ?></td>
                                <td><?php echo htmlspecialchars($game['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($game['plataforma_nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($game['genero_nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($game['fecha_lanzamiento'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="d-flex gap-2">
                                    <a href="<?php echo ROUTER; ?>?action=admin-panel&edit_game=<?php echo (int) $game['id']; ?>" class="btn btn-sm btn-warning">Editar</a>
                                    <form action="<?php echo ROUTER; ?>" method="POST"
                                          data-confirm-title="Eliminar videojuego"
                                          data-confirm="Se eliminará el juego del catálogo global y de todas las colecciones."
                                          data-confirm-btn="Sí, eliminar">
                                        <input type="hidden" name="action" value="delete-game">
                                        <input type="hidden" name="game_id" value="<?php echo (int) $game['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Pestaña 2: Usuarios -->
        <div class="tab-pane fade" id="tab-users" role="tabpanel">
            <div class="ga-table-scroll">
                <table class="table table-striped table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Nick</th>
                            <th>Nombre completo</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Último acceso</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td><?php echo (int) $u['id']; ?></td>
                                <td><?php echo htmlspecialchars($u['nombre_usuario'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($u['nombre_completo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><span class="badge bg-info text-dark"><?php echo htmlspecialchars($u['rol_nombre'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td><?php echo htmlspecialchars($u['ultimo_acceso'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="d-flex gap-2">
                                    <a href="<?php echo ROUTER; ?>?action=admin-panel&edit_user=<?php echo (int) $u['id']; ?>" class="btn btn-sm btn-warning">Editar</a>
                                    <?php if ((int) $u['id'] !== (int) ($_SESSION['user_id'] ?? 0)): ?>
                                        <form action="<?php echo ROUTER; ?>" method="POST"
                                              data-confirm-title="Eliminar usuario"
                                              data-confirm="Se eliminará el usuario y su colección asociada."
                                              data-confirm-btn="Sí, eliminar">
                                            <input type="hidden" name="action" value="admin-delete-user">
                                            <input type="hidden" name="target_user_id" value="<?php echo (int) $u['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require_once(dirname(__DIR__) . '/partials/footer.php'); ?>