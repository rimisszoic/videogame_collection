<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once(__DIR__ . '/config/const.php');
require_once(__DIR__ . '/config/auth_guard.php');

$modelsDir = (defined('ROOT') && defined('MODELS'))
    ? ROOT . MODELS
    : __DIR__ . '/model/';

require_once($modelsDir . 'Collection.php');

$collectionModel = new Collection();
$collectionModel->getCollections();

$pageTitle = 'Game Archive - Colecciones';
require_once(__DIR__ . '/resources/views/partials/header.php');
?>

<div class="container py-4">
    <h1 class="h3 text-center mb-4">Colecciones</h1>
    <?php $collectionModel->renderCollections(); ?>
</div>

<?php require_once(__DIR__ . '/resources/views/partials/footer.php'); ?>