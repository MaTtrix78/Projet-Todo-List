<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';

exigerConnexion();

$pageTitle = 'Mes listes — Todo App';
$utilisateurId = (int) getUtilisateurId();
$listesBrutes = trouverListesParUtilisateur($pdo, $utilisateurId);

$listes = [];
foreach ($listesBrutes as $liste) {
    $nbTaches = (int) $liste['nb_taches'];
    $nbTerminees = (int) $liste['nb_taches_terminees'];
    $couleur = (string) ($liste['couleur'] ?? '#3B82F6');
    if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleur) !== 1) {
        $couleur = '#3B82F6';
    }

    $listes[] = [
        'id'           => (int) $liste['id'],
        'nom'          => (string) $liste['nom'],
        'couleur'      => $couleur,
        'nb_taches'    => $nbTaches,
        'nb_terminees' => $nbTerminees,
        'pourcentage'  => calculerPourcentageTerminees($nbTaches, $nbTerminees),
    ];
}

require_once __DIR__ . '/inc/entete.php';
?>

<section class="lists-section">
    <div class="section-header">
        <h1>Mes listes</h1>
    </div>

    <?php if (empty($listes)): ?>
        <div class="empty-state">
            <p>Vous n'avez aucune liste pour le moment.</p>
        </div>
    <?php else: ?>
        <div class="lists-grid">
            <?php foreach ($listes as $liste): ?>
                <article class="list-card" style="border-left-color: <?= e($liste['couleur']) ?>;">
                    <h2>
                        <a href="liste.php?id=<?= $liste['id'] ?>">
                            <?= e($liste['nom']) ?>
                        </a>
                    </h2>

                    <p class="list-stats">
                        <?= $liste['nb_taches'] ?> tâche<?= $liste['nb_taches'] > 1 ? 's' : '' ?>
                        (<?= $liste['nb_terminees'] ?> terminée<?= $liste['nb_terminees'] > 1 ? 's' : '' ?>)
                        — <strong><?= $liste['pourcentage'] ?> %</strong>
                    </p>

                    <div class="progress-bar" aria-label="Avancement : <?= $liste['pourcentage'] ?> %">
                        <div class="progress-fill" style="width: <?= $liste['pourcentage'] ?>%; background-color: <?= e($liste['couleur']) ?>;"></div>
                    </div>

                    <p class="list-actions">
                        <a href="liste.php?id=<?= $liste['id'] ?>" class="btn btn-primary btn-sm">Consulter la liste</a>
                    </p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
require_once __DIR__ . '/inc/pied.php';
