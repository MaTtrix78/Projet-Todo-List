<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Page introuvable — Todo App';
$messageIntrouvable = $messageIntrouvable ?? 'La ressource demandée est introuvable ou vous n\'y avez pas accès.';

require_once __DIR__ . '/entete.php';
?>

<section class="not-found-section">
    <h1>Page introuvable (404)</h1>
    <p><?= e($messageIntrouvable) ?></p>
    <p>
        <a href="<?= e(url('inc/listes.php')) ?>" class="btn btn-primary">Retour à mes listes</a>
        <a href="<?= e(url('index.php')) ?>" class="btn btn-secondary">Accueil</a>
    </p>
</section>

<?php
require_once __DIR__ . '/pied.php';
