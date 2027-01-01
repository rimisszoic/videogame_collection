<?php
$pageTitle = 'Colección - Game Archive';
require_once(dirname(__DIR__, 3) . '/config/auth_guard.php');

$modelsDir = (defined('ROOT') && defined('MODELS'))
    ? ROOT . MODELS
    : dirname(__DIR__, 3) . '/model/';

require_once($modelsDir . 'Collection.php');
require_once($modelsDir . 'Gallery.php');
require_once(dirname(__DIR__) . '/partials/header.php');

$isLogged = isLoggedIn();
$currentUserId = $isLogged ? (int) $_SESSION['user_id'] : 0;

if (isset($_GET['user']) && is_numeric($_GET['user']) && (int) $_GET['user'] > 0) {
    $requestedOwnerId = (int) $_GET['user'];
    if (($_SESSION['active_collection_owner'] ?? null) !== $requestedOwnerId) {
        $_SESSION['active_collection_owner'] = $requestedOwnerId;
        $_SESSION['collection_edit_mode'] = false;
    }
}

$ownerId = (int) ($_SESSION['active_collection_owner'] ?? $currentUserId);
if ($ownerId > 0 && empty($_SESSION['active_collection_owner'])) {
    $_SESSION['active_collection_owner'] = $ownerId;
}

$isOwner = $isLogged && $ownerId > 0 && $ownerId === $currentUserId;
$isEditMode = $isOwner && isCollectionEditActive();

$collectionModel = new Collection();
$ownerInfo = $ownerId > 0 ? $collectionModel->getCollectionByUserId($ownerId) : null;
$collectionId = (int) ($ownerInfo['collectionId'] ?? 0);

$platforms = $collectionModel->getPlatformsWithCounts();
$genres = $collectionModel->getGenres();

$filterPlatform = isset($_GET['platform']) && is_numeric($_GET['platform']) ? (int) $_GET['platform'] : null;
$filterGenre = isset($_GET['genre']) && is_numeric($_GET['genre']) ? (int) $_GET['genre'] : null;
$filterSearch = trim($_GET['q'] ?? '');

$games = $ownerId > 0 ? $collectionModel->filterGames($ownerId, $filterPlatform, $filterGenre, $filterSearch) : [];
$catalogGames = $isEditMode ? $collectionModel->filterGames(null, null, null, '') : [];

$galleryModel = new Gallery();
$galleryByGame = $collectionId > 0 ? $galleryModel->getPicturesByCollectionGroupedByGame($collectionId) : [];
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="h3 mb-1">
                Colección de <?php echo htmlspecialchars((string) ($ownerInfo['username'] ?? 'Usuario'), ENT_QUOTES, 'UTF-8'); ?>
            </h1>
            <p class="text-muted mb-0">
                <?php echo count($games); ?> videojuego(s) ·
                <span class="badge <?php echo $isEditMode ? 'bg-warning text-dark' : 'bg-secondary'; ?>">
                    <?php echo $isEditMode ? 'Modo edición' : 'Modo lectura'; ?>
                </span>
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <?php if ($isOwner): ?>
                <form action="/videogame_collection/controller/toggle_edit_mode.php" method="POST" class="d-inline">
                    <button type="submit" class="btn <?php echo $isEditMode ? 'btn-warning' : 'btn-outline-secondary'; ?>" data-no-lock="1">
                        <i class="fa fa-pencil"></i>
                        <?php echo $isEditMode ? 'Salir de edición' : 'Activar edición'; ?>
                    </button>
                </form>
            <?php endif; ?>

            <div class="btn-group" role="group" aria-label="Exportar">
                <a href="/videogame_collection/controller/export_collection.php?format=pdf" class="btn btn-outline-danger btn-sm">PDF</a>
                <a href="/videogame_collection/controller/export_collection.php?format=csv" class="btn btn-outline-primary btn-sm">CSV</a>
                <a href="/videogame_collection/controller/export_collection.php?format=excel" class="btn btn-outline-success btn-sm">Excel</a>
                <a href="/videogame_collection/controller/export_collection.php?format=bin" class="btn btn-outline-dark btn-sm">.bin</a>
            </div>
        </div>
    </div>

    <?php if ($isEditMode): ?>
        <div class="ga-edit-banner mb-4">
            <i class="fa fa-pencil-square-o"></i>
            Modo edición activo: puedes añadir/quitar videojuegos y gestionar las fotografías propias de cada juego.
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-5">
                <div class="card ga-card h-100">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3"><i class="fa fa-plus-circle text-success"></i> Añadir juego del catálogo</h6>
                        <form action="/videogame_collection/controller/manage_collection.php" method="POST" class="d-flex gap-2">
                            <input type="hidden" name="op" value="add_game">
                            <select name="game_id" class="form-select form-select-sm" required>
                                <option value="">Selecciona un videojuego</option>
                                <?php foreach ($catalogGames as $cg): ?>
                                    <option value="<?php echo (int) $cg['id']; ?>">
                                        <?php echo htmlspecialchars($cg['juego'] . ' (' . $cg['plataforma'] . ')', ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-success btn-sm">Añadir</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card ga-card h-100">
                    <div class="card-body">
                        <h6 class="fw-bold mb-3"><i class="fa fa-camera text-info"></i> Subir foto a un videojuego</h6>
                        <form action="/videogame_collection/controller/gallery_upload.php" method="POST" enctype="multipart/form-data" class="row g-2">
                            <div class="col-md-4">
                                <select name="game_id" class="form-select form-select-sm" required>
                                    <option value="">Juego...</option>
                                    <?php foreach ($games as $g): ?>
                                        <option value="<?php echo (int) $g['id']; ?>"><?php echo htmlspecialchars($g['juego'], ENT_QUOTES, 'UTF-8'); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="file" name="gallery_photo" class="form-control form-control-sm" accept="image/*" data-preview-target="#galleryPreview" required>
                            </div>
                            <div class="col-md-4">
                                <input type="text" name="description" class="form-control form-control-sm" placeholder="Descripción opcional">
                            </div>
                            <div class="col-12 d-flex justify-content-between align-items-center">
                                <img id="galleryPreview" class="ga-upload-preview" alt="Vista previa">
                                <button type="submit" class="btn btn-info text-white btn-sm ms-auto">Subir foto</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Filtro instantáneo + filtro servidor -->
    <div class="card ga-card mb-4">
        <div class="card-body">
            <div class="row g-2 align-items-center">
                <div class="col-md-4">
                    <input type="text" id="quickCollectionSearch" class="form-control form-control-sm" placeholder="Filtro instantáneo (título, plataforma, género)...">
                </div>
                <div class="col-md-8">
                    <form method="GET" action="view_collection.php" class="row g-2">
                        <?php if ($ownerId > 0): ?>
                            <input type="hidden" name="user" value="<?php echo $ownerId; ?>">
                        <?php endif; ?>
                        <?php if ($filterSearch !== ''): ?>
                            <input type="hidden" name="q" value="<?php echo htmlspecialchars($filterSearch, ENT_QUOTES, 'UTF-8'); ?>">
                        <?php endif; ?>
                        <div class="col-sm-4">
                            <select name="platform" class="form-select form-select-sm">
                                <option value="">Todas las plataformas</option>
                                <?php foreach ($platforms as $p): ?>
                                    <option value="<?php echo (int) $p['id']; ?>" <?php echo $filterPlatform === (int) $p['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($p['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-4">
                            <select name="genre" class="form-select form-select-sm">
                                <option value="">Todos los géneros</option>
                                <?php foreach ($genres as $g): ?>
                                    <option value="<?php echo (int) $g['id']; ?>" <?php echo $filterGenre === (int) $g['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($g['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-4 d-flex gap-1">
                            <button type="submit" class="btn btn-primary btn-sm w-100">Filtrar</button>
                            <a href="view_collection.php<?php echo $ownerId > 0 ? '?user=' . $ownerId : ''; ?>" class="btn btn-outline-secondary btn-sm">Limpiar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($games)): ?>
        <div class="ga-empty-state">
            <i class="fa fa-gamepad fa-3x mb-3"></i>
            <h5>No hay videojuegos en esta vista</h5>
            <p class="mb-0"><?php echo $isEditMode ? 'Añade tu primer videojuego usando el formulario superior.' : 'No se encontraron juegos con los filtros actuales.'; ?></p>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
            <?php foreach ($games as $game): ?>
                <?php
                $gid = (int) $game['id'];
                $photoCount = isset($galleryByGame[$gid]) ? count($galleryByGame[$gid]) : 0;
                $searchStr = strtolower($game['juego'] . ' ' . $game['plataforma'] . ' ' . $game['genero']);
                ?>
                <div class="col game-card-item" data-search="<?php echo htmlspecialchars($searchStr, ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="card ga-card h-100">
                        <div class="ga-card-cover-wrap">
                            <img src="<?php echo htmlspecialchars($game['portada'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($game['juego'], ENT_QUOTES, 'UTF-8'); ?>">
                            <span class="ga-badge-top-left"><?php echo htmlspecialchars($game['plataforma'], ENT_QUOTES, 'UTF-8'); ?></span>
                            <span class="ga-badge-top-right"><i class="fa fa-camera"></i> <?php echo $photoCount; ?></span>
                        </div>
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div>
                                <h5 class="card-title h6 fw-bold mb-1"><?php echo htmlspecialchars($game['juego'], ENT_QUOTES, 'UTF-8'); ?></h5>
                                <p class="text-muted small mb-3">
                                    <?php echo htmlspecialchars($game['genero'], ENT_QUOTES, 'UTF-8'); ?> ·
                                    <?php echo htmlspecialchars($game['fecha_lanzamiento'], ENT_QUOTES, 'UTF-8'); ?>
                                </p>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button"
                                        class="btn btn-sm btn-outline-info open-game-gallery-btn"
                                        data-game-id="<?php echo $gid; ?>"
                                        data-game-title="<?php echo htmlspecialchars($game['juego'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-bs-toggle="modal"
                                        data-bs-target="#gameGalleryModal"
                                        data-no-lock="1">
                                    <i class="fa fa-picture-o"></i> Galería (<?php echo $photoCount; ?>)
                                </button>
                                <?php if ($isEditMode): ?>
                                    <form action="/videogame_collection/controller/manage_collection.php" method="POST"
                                          data-confirm-title="Quitar videojuego"
                                          data-confirm="Se quitará este juego y sus fotos de tu colección."
                                          data-confirm-btn="Sí, quitar">
                                        <input type="hidden" name="op" value="remove_game">
                                        <input type="hidden" name="game_id" value="<?php echo $gid; ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i> Quitar</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <div id="emptyFilterMsg" class="ga-empty-state mt-4 d-none">
            <i class="fa fa-search fa-2x mb-2"></i>
            <p class="mb-0">Ningún juego coincide con tu búsqueda instantánea.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Modal con carrusel dinámico por videojuego -->
<div class="modal fade" id="gameGalleryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="gameGalleryModalLabel">Galería</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="gameGalleryModalBody"></div>
        </div>
    </div>
</div>

<script>
(function () {
    const galleryByGame = <?php echo json_encode($galleryByGame, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const isEditMode = <?php echo $isEditMode ? 'true' : 'false'; ?>;
    const titleEl = document.getElementById('gameGalleryModalLabel');
    const bodyEl = document.getElementById('gameGalleryModalBody');

    function esc(s) {
        return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    document.querySelectorAll('.open-game-gallery-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const gid = String(btn.dataset.gameId || '');
            const gTitle = btn.dataset.gameTitle || 'Videojuego';
            const pics = galleryByGame[gid] || [];
            titleEl.textContent = 'Galería: ' + gTitle;

            if (!pics.length) {
                bodyEl.innerHTML = '<div class="alert alert-info mb-0">Este videojuego aún no tiene fotografías propias en esta colección.</div>';
                return;
            }

            const items = pics.map((pic, i) => `
                <div class="carousel-item${i === 0 ? ' active' : ''}">
                    <img src="${esc(pic.imagen)}" class="d-block w-100 rounded" style="max-height:430px;object-fit:contain;background:#0f172a;" alt="Foto ${i + 1}">
                </div>`).join('');

            const controls = pics.length > 1 ? `
                <button class="carousel-control-prev" type="button" data-bs-target="#perGameCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#perGameCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon"></span>
                </button>` : '';

            const firstPic = pics[0];
            const infoText = `1 / ${pics.length}${firstPic.descripcion ? ' · ' + esc(firstPic.descripcion) : ''}`;

            const deleteBar = isEditMode ? `
                <form action="/videogame_collection/controller/manage_collection.php" method="POST" class="m-0" id="deleteActivePhotoForm">
                    <input type="hidden" name="op" value="delete_photo">
                    <input type="hidden" name="photo_id" id="activePhotoIdInput" value="${parseInt(firstPic.id, 10)}">
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa fa-trash"></i> Borrar foto</button>
                </form>` : '';

            bodyEl.innerHTML = `
                <div id="perGameCarousel" class="carousel slide" data-bs-ride="false" data-bs-interval="false">
                    <div class="carousel-inner">${items}</div>
                    ${controls}
                </div>
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <span class="text-muted small" id="carouselPhotoMeta">${infoText}</span>
                    ${deleteBar}
                </div>`;

            const carouselEl = document.getElementById('perGameCarousel');
            if (carouselEl) {
                carouselEl.addEventListener('slid.bs.carousel', (ev) => {
                    const idx = typeof ev.to === 'number' ? ev.to : 0;
                    const currentPic = pics[idx];
                    if (!currentPic) return;

                    const metaEl = document.getElementById('carouselPhotoMeta');
                    if (metaEl) {
                        metaEl.textContent = `${idx + 1} / ${pics.length}${currentPic.descripcion ? ' · ' + esc(currentPic.descripcion) : ''}`;
                    }

                    const inputEl = document.getElementById('activePhotoIdInput');
                    if (inputEl) {
                        inputEl.value = parseInt(currentPic.id, 10);
                    }
                });
            }
        });
    });
})();
</script>

<?php require_once(dirname(__DIR__) . '/partials/footer.php'); ?>