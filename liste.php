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

$listeIdVerifie = (int) $liste['id'];
$pageTitle = (string) $liste['nom'] . ' — Todo App';
$couleurListe = (string) ($liste['couleur'] ?? '#3B82F6');
if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleurListe) !== 1) {
    $couleurListe = '#3B82F6';
}

$libellesStatuts = getLibellesStatuts();
$libellesPriorites = getLibellesPriorites();

$formAjout = recupererErreursFormulaire('tache_ajout_' . $listeIdVerifie);
$erreursAjout = $formAjout['erreurs'];
$saisieTitre = $formAjout['saisies']['titre'] ?? '';
$saisieDescription = $formAjout['saisies']['description'] ?? '';
$saisiePriorite = $formAjout['saisies']['priorite'] ?? 'moyenne';
$saisieStatut = $formAjout['saisies']['statut'] ?? 'a_faire';
$saisieEcheance = $formAjout['saisies']['echeance'] ?? '';

$tachesBrutes = trouverTachesParListe($pdo, $listeIdVerifie);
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

    <div class="panel form-panel">
        <h2>Ajouter une tâche</h2>

        <?php if (!empty($erreursAjout)): ?>
            <div class="error-box" role="alert">
                <ul>
                    <?php foreach ($erreursAjout as $erreur): ?>
                        <li><?= e($erreur) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="tache_ajouter.php" class="task-form" novalidate>
            <input type="hidden" name="liste_id" value="<?= $listeIdVerifie ?>">

            <div class="form-row">
                <div class="form-group form-group-grow">
                    <label for="titre-tache">Titre</label>
                    <input
                        type="text"
                        id="titre-tache"
                        name="titre"
                        maxlength="150"
                        value="<?= e($saisieTitre) ?>"
                        placeholder="Ex. : Relire le rapport"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="priorite-tache">Priorité</label>
                    <select id="priorite-tache" name="priorite">
                        <?php foreach ($libellesPriorites as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>" <?= $saisiePriorite === $valeur ? 'selected' : '' ?>>
                                <?= e($libelle) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="statut-tache">Statut</label>
                    <select id="statut-tache" name="statut">
                        <?php foreach ($libellesStatuts as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>" <?= $saisieStatut === $valeur ? 'selected' : '' ?>>
                                <?= e($libelle) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="echeance-tache">Échéance (facultative)</label>
                    <input
                        type="datetime-local"
                        id="echeance-tache"
                        name="echeance"
                        value="<?= e($saisieEcheance) ?>"
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="description-tache">Description (facultative)</label>
                <textarea
                    id="description-tache"
                    name="description"
                    rows="2"
                    placeholder="Détails éventuels..."
                ><?= e($saisieDescription) ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">Ajouter la tâche</button>
        </form>
    </div>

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
                    </div>

                    <div class="task-actions">
                        <form method="post" action="tache_statut.php" class="inline-action-form">
                            <input type="hidden" name="tache_id" value="<?= $tache['id'] ?>">
                            <label for="statut-<?= $tache['id'] ?>" class="sr-only">Statut de la tâche</label>
                            <select id="statut-<?= $tache['id'] ?>" name="statut" class="select-sm">
                                <?php foreach ($libellesStatuts as $valeur => $libelle): ?>
                                    <option value="<?= e($valeur) ?>" <?= $tache['statut'] === $valeur ? 'selected' : '' ?>>
                                        <?= e($libelle) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-secondary btn-sm">Mettre à jour</button>
                        </form>

                        <form method="post" action="tache_supprimer.php" class="inline-action-form" onsubmit="return confirm('Supprimer cette tâche ?');">
                            <input type="hidden" name="tache_id" value="<?= $tache['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php
require_once __DIR__ . '/inc/pied.php';
