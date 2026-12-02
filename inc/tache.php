<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

exigerConnexion();

$utilisateurId = (int) getUtilisateurId();
$libellesStatuts = getLibellesStatuts();
$libellesPriorites = getLibellesPriorites();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'ajouter') {
        $listeId = filter_input(INPUT_POST, 'liste_id', FILTER_VALIDATE_INT);

        if (!is_int($listeId) || $listeId <= 0 || trouverListeParIdEtUtilisateur($pdo, $listeId, $utilisateurId) === null) {
            ajouterMessage('Liste introuvable ou accès non autorisé.', 'erreur');
            rediriger('inc/listes.php');
        }

        $titre = trim((string) ($_POST['titre'] ?? ''));
        $descriptionBrute = trim((string) ($_POST['description'] ?? ''));
        $priorite = (string) ($_POST['priorite'] ?? 'moyenne');
        $statut = (string) ($_POST['statut'] ?? 'a_faire');
        $echeanceBrute = trim((string) ($_POST['echeance'] ?? ''));
        $erreurs = [];

        if ($titre === '') {
            $erreurs[] = 'Le titre de la tâche est obligatoire.';
        } elseif (mb_strlen($titre, 'UTF-8') > 150) {
            $erreurs[] = 'Le titre de la tâche ne doit pas dépasser 150 caractères.';
        }

        if (!isset($libellesPriorites[$priorite])) {
            $erreurs[] = 'La priorité sélectionnée est invalide.';
        }

        if (!isset($libellesStatuts[$statut])) {
            $erreurs[] = 'Le statut sélectionné est invalide.';
        }

        $echeanceSql = parserEcheance($echeanceBrute);
        if ($echeanceSql === false) {
            $erreurs[] = 'La date d\'échéance est invalide.';
        }

        if (!empty($erreurs)) {
            definirErreursFormulaire('tache_ajout_' . $listeId, $erreurs, [
                'titre'       => $titre,
                'description' => $descriptionBrute,
                'priorite'    => $priorite,
                'statut'      => $statut,
                'echeance'    => $echeanceBrute,
            ]);
            rediriger('inc/tache.php?id=' . $listeId);
        }

        $description = $descriptionBrute === '' ? null : $descriptionBrute;
        creerTache($pdo, $listeId, $titre, $description, $priorite, $statut, $echeanceSql);

        ajouterMessage('La tâche « ' . $titre . ' » a été ajoutée.', 'succes');
        rediriger('inc/tache.php?id=' . $listeId);
    }

    if ($action === 'statut') {
        $tacheId = filter_input(INPUT_POST, 'tache_id', FILTER_VALIDATE_INT);
        $nouveauStatut = (string) ($_POST['statut'] ?? '');

        if (!is_int($tacheId) || $tacheId <= 0) {
            ajouterMessage('Tâche introuvable.', 'erreur');
            rediriger('inc/listes.php');
        }

        $tache = trouverTacheParIdEtUtilisateur($pdo, $tacheId, $utilisateurId);
        if ($tache === null) {
            ajouterMessage('Tâche introuvable ou accès non autorisé.', 'erreur');
            rediriger('inc/listes.php');
        }

        $listeIdVerifie = (int) $tache['liste_id'];

        if (!isset($libellesStatuts[$nouveauStatut])) {
            ajouterMessage('Le statut sélectionné est invalide.', 'erreur');
            rediriger('inc/tache.php?id=' . $listeIdVerifie);
        }

        changerStatutTache($pdo, $tacheId, $utilisateurId, $nouveauStatut);
        ajouterMessage('Le statut de la tâche a été mis à jour (« ' . libelleStatut($nouveauStatut) . ' »).', 'succes');
        rediriger('inc/tache.php?id=' . $listeIdVerifie);
    }

    if ($action === 'supprimer') {
        $tacheId = filter_input(INPUT_POST, 'tache_id', FILTER_VALIDATE_INT);

        if (!is_int($tacheId) || $tacheId <= 0) {
            ajouterMessage('Tâche introuvable.', 'erreur');
            rediriger('inc/listes.php');
        }

        $tache = trouverTacheParIdEtUtilisateur($pdo, $tacheId, $utilisateurId);
        if ($tache === null) {
            ajouterMessage('Tâche introuvable ou accès non autorisé.', 'erreur');
            rediriger('inc/listes.php');
        }

        $listeIdVerifie = (int) $tache['liste_id'];
        supprimerTache($pdo, $tacheId, $utilisateurId);

        ajouterMessage('La tâche « ' . (string) $tache['titre'] . ' » a été supprimée.', 'succes');
        rediriger('inc/tache.php?id=' . $listeIdVerifie);
    }

    ajouterMessage('Action non reconnue.', 'erreur');
    rediriger('inc/listes.php');
}

$listeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$liste = null;
if (is_int($listeId) && $listeId > 0) {
    $liste = trouverListeParIdEtUtilisateur($pdo, $listeId, $utilisateurId);
}

if ($liste === null) {
    http_response_code(404);
    $pageTitle = 'Liste introuvable — Todo App';
    $messageIntrouvable = 'Cette liste n\'existe pas ou ne vous appartient pas.';
    require_once __DIR__ . '/introuvable.php';
    exit;
}

$listeIdVerifie = (int) $liste['id'];
$pageTitle = (string) $liste['nom'] . ' — Todo App';
$couleurListe = (string) ($liste['couleur'] ?? '#3B82F6');
if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleurListe) !== 1) {
    $couleurListe = '#3B82F6';
}

$formAjout = recupererErreursFormulaire('tache_ajout_' . $listeIdVerifie);
$erreursAjout = $formAjout['erreurs'];
$saisieTitre = $formAjout['saisies']['titre'] ?? '';
$saisieDescription = $formAjout['saisies']['description'] ?? '';
$saisiePriorite = $formAjout['saisies']['priorite'] ?? 'moyenne';
$saisieStatut = $formAjout['saisies']['statut'] ?? 'a_faire';
$saisieEcheance = $formAjout['saisies']['echeance'] ?? '';

$tachesBrutes = trouverTachesParListe($pdo, $listeIdVerifie);
$nbTotalTaches = count($tachesBrutes);

$optionsTri = getOptionsTri();
$filtreStatut = (string) ($_GET['statut'] ?? '');
if ($filtreStatut !== '' && !isset($libellesStatuts[$filtreStatut])) {
    $filtreStatut = '';
}

$filtrePriorite = (string) ($_GET['priorite'] ?? '');
if ($filtrePriorite !== '' && !isset($libellesPriorites[$filtrePriorite])) {
    $filtrePriorite = '';
}

$filtreRecherche = trim((string) ($_GET['recherche'] ?? ''));

$filtreTri = (string) ($_GET['tri'] ?? 'defaut');
if (!isset($optionsTri[$filtreTri])) {
    $filtreTri = 'defaut';
}

$filtresActifs = $filtreStatut !== '' || $filtrePriorite !== '' || $filtreRecherche !== '' || $filtreTri !== 'defaut';

$tachesFiltrees = filtrerEtTrierTaches(
    $tachesBrutes,
    $filtreStatut,
    $filtrePriorite,
    $filtreRecherche,
    $filtreTri
);

$taches = [];
foreach ($tachesFiltrees as $tache) {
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

require_once __DIR__ . '/entete.php';
?>

<section class="list-detail-section">
    <p class="breadcrumb">
        <a href="<?= e(url('inc/listes.php')) ?>">&larr; Retour à mes listes</a>
    </p>

    <header class="list-detail-header" style="border-left-color: <?= e($couleurListe) ?>;">
        <h1><?= e((string) $liste['nom']) ?></h1>
        <p class="list-meta">
            <?php if ($filtresActifs): ?>
                <?= count($taches) ?> tâche<?= count($taches) > 1 ? 's' : '' ?> affichée<?= count($taches) > 1 ? 's' : '' ?> sur <?= $nbTotalTaches ?>
            <?php else: ?>
                <?= $nbTotalTaches ?> tâche<?= $nbTotalTaches > 1 ? 's' : '' ?>
            <?php endif; ?>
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

        <form method="post" action="<?= e(url('inc/tache.php?id=' . $listeIdVerifie)) ?>" class="task-form" novalidate>
            <input type="hidden" name="action" value="ajouter">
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

    <div class="panel form-panel">
        <h2>Filtrer et trier les tâches</h2>

        <form method="get" action="<?= e(url('inc/tache.php')) ?>" class="filter-form">
            <input type="hidden" name="id" value="<?= $listeIdVerifie ?>">

            <div class="form-row">
                <div class="form-group form-group-grow">
                    <label for="filtre-recherche">Recherche par titre</label>
                    <input
                        type="text"
                        id="filtre-recherche"
                        name="recherche"
                        value="<?= e($filtreRecherche) ?>"
                        placeholder="Mot-clé dans le titre..."
                    >
                </div>

                <div class="form-group">
                    <label for="filtre-statut">Statut</label>
                    <select id="filtre-statut" name="statut">
                        <option value="">Tous les statuts</option>
                        <?php foreach ($libellesStatuts as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>" <?= $filtreStatut === $valeur ? 'selected' : '' ?>>
                                <?= e($libelle) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="filtre-priorite">Priorité</label>
                    <select id="filtre-priorite" name="priorite">
                        <option value="">Toutes les priorités</option>
                        <?php foreach ($libellesPriorites as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>" <?= $filtrePriorite === $valeur ? 'selected' : '' ?>>
                                <?= e($libelle) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="filtre-tri">Trier par</label>
                    <select id="filtre-tri" name="tri">
                        <?php foreach ($optionsTri as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>" <?= $filtreTri === $valeur ? 'selected' : '' ?>>
                                <?= e($libelle) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary btn-sm">Appliquer</button>
                <a href="<?= e(url('inc/tache.php?id=' . $listeIdVerifie)) ?>" class="btn btn-secondary btn-sm">Réinitialiser</a>
            </div>
        </form>
    </div>

    <?php if (empty($taches)): ?>
        <div class="empty-state">
            <?php if ($nbTotalTaches === 0): ?>
                <p>Cette liste ne contient aucune tâche pour le moment.</p>
            <?php else: ?>
                <p>Aucune tâche ne correspond à vos critères.</p>
            <?php endif; ?>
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
                        <form method="post" action="<?= e(url('inc/tache.php?id=' . $listeIdVerifie)) ?>" class="inline-action-form">
                            <input type="hidden" name="action" value="statut">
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

                        <form method="post" action="<?= e(url('inc/tache.php?id=' . $listeIdVerifie)) ?>" class="inline-action-form" onsubmit="return confirm('Supprimer cette tâche ?');">
                            <input type="hidden" name="action" value="supprimer">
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
require_once __DIR__ . '/pied.php';
