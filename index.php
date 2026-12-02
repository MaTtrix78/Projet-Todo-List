<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';

$pageTitle = 'Accueil — Todo App';
$utilisateurConnecte = getUtilisateurIdentifiant();

require_once __DIR__ . '/inc/entete.php';
?>

<section class="home-empty">
    <h1>Tableau de bord</h1>
    <?php if ($utilisateurConnecte !== null): ?>
        <p>Bienvenue, <strong><?= e($utilisateurConnecte) ?></strong>. Vous êtes connecté.</p>
        <p><a href="<?= e(url('inc/listes.php')) ?>" class="btn btn-primary">Voir mes listes</a></p>
    <?php else: ?>
        <p>
            Bienvenue sur Todo App.
            <a href="<?= e(url('inc/connexion.php')) ?>">Connectez-vous</a>
            ou
            <a href="<?= e(url('inc/inscription.php')) ?>">créez un compte</a>
            pour gérer vos listes de tâches.
        </p>
    <?php endif; ?>
</section>

<?php
require_once __DIR__ . '/inc/pied.php';
