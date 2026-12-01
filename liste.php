<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';

exigerConnexion();

$utilisateurId = (int) getUtilisateurId();
$listeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$liste = null;
if (is_int($listeId) && $listeId > 0) {
    $liste = trouverListeParIdEtUtilisateur($pdo, $listeId, $utilisateurId);
}

if ($liste === null) {
    http_response_code(404);
    $pageTitle = 'Liste introuvable — Todo App';
    $messageIntrouvable = 'Cette liste n\'existe pas ou ne vous appartient pas.';
    require_once __DIR__ . '/inc/introuvable.php';
    exit;
}

$pageTitle = (string) $liste['nom'] . ' — Todo App';
$couleurListe = (string) ($liste['couleur'] ?? '#3B82F6');
if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleurListe) !== 1) {
    $couleurListe = '#3B82F6';
}

$tachesBrutes = trouverTachesParListe($pdo, (int) $liste['id']);
$taches = [];
foreach ($tachesBrutes as $tache) {
    $statut = (string) $tache['statut'];
    $priorite = (string) $tache['priorite'];

    $taches[] = [
        'id'               => (int) $tache['id'],
        'titre'            => (string) $tache['titre'],
        'description'      => $tache['description'] !== null ? (string) $tache['description'] : null,
        'statut'           => $statut,
        'statut_libelle'   => libelleStatut($statut),
        'priorite'         => $priorite,
        'priorite_libelle' => libellePriorite($priorite),
        'echeance'         => formaterDate($tache['echeance'] !== null ? (string) $tache['echeance'] : null),
    ];
}

require_once __DIR__ . '/inc/entete.php';
?>

<section class="list-detail-section">
    <p class="breadcrumb">
        <a href="listes.php">&larr; Retour à mes listes</a>
    </p>

    <header class="list-detail-header" style="border-left-color: <?= e($couleurListe) ?>;">
        <h1><?= e((string) $liste['nom']) ?></h1>
        <p class="list-meta">
            <?= count($taches) ?> tâche<?= count($taches) > 1 ? 's' : '' ?>
        </p>
    </header>

    <?php if (empty($taches)): ?>
        <div class="empty-state">
            <p>Cette liste ne contient aucune tâche pour le moment.</p>
        </div>
    <?php else: ?>
        <ul class="task-list">
            <?php foreach ($taches as $tache): ?>
                <li class="task-item task-status-<?= e($tache['statut']) ?>">
                    <div class="task-main">
                        <h2 class="task-title"><?= e($tache['titre']) ?></h2>
                        <?php if ($tache['description'] !== null && $tache['description'] !== ''): ?>
                            <p class="task-description"><?= nl2br(e($tache['description'])) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="task-badges">
                        <span class="badge badge-status badge-status-<?= e($tache['statut']) ?>">
                            <?= e($tache['statut_libelle']) ?>
                        </span>
                        <span class="badge badge-priority badge-priority-<?= e($tache['priorite']) ?>">
                            Priorité : <?= e($tache['priorite_libelle']) ?>
                        </span>
                        <span class="task-due">
                            Échéance : <?= e($tache['echeance']) ?>
                        </span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php
require_once __DIR__ . '/inc/pied.php';
