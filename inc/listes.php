<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

exigerConnexion();

$utilisateurId = (int) getUtilisateurId();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'ajouter') {
        $nom = trim((string) ($_POST['nom'] ?? ''));
        $couleur = trim((string) ($_POST['couleur'] ?? '#3B82F6'));
        $erreurs = [];

        if ($nom === '') {
            $erreurs[] = 'Le nom de la liste est obligatoire.';
        } elseif (mb_strlen($nom, 'UTF-8') > 100) {
            $erreurs[] = 'Le nom de la liste ne doit pas dépasser 100 caractères.';
        }

        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleur) !== 1) {
            $erreurs[] = 'La couleur choisie est invalide.';
            $couleur = '#3B82F6';
        }

        if (!empty($erreurs)) {
            definirErreursFormulaire('liste_ajout', $erreurs, [
                'nom'     => $nom,
                'couleur' => $couleur,
            ]);
            rediriger('inc/listes.php');
        }

        creerListe($pdo, $nom, $utilisateurId, $couleur);
        ajouterMessage('La liste « ' . $nom . ' » a été créée.', 'succes');
        rediriger('inc/listes.php');
    }

    if ($action === 'renommer') {
        $listeId = filter_input(INPUT_POST, 'liste_id', FILTER_VALIDATE_INT);
        $nouveauNom = trim((string) ($_POST['nom'] ?? ''));

        if (!is_int($listeId) || $listeId <= 0 || trouverListeParIdEtUtilisateur($pdo, $listeId, $utilisateurId) === null) {
            ajouterMessage('Liste introuvable ou accès non autorisé.', 'erreur');
            rediriger('inc/listes.php');
        }

        $erreurs = [];
        if ($nouveauNom === '') {
            $erreurs[] = 'Le nom de la liste est obligatoire.';
        } elseif (mb_strlen($nouveauNom, 'UTF-8') > 100) {
            $erreurs[] = 'Le nom de la liste ne doit pas dépasser 100 caractères.';
        }

        if (!empty($erreurs)) {
            definirErreursFormulaire('liste_renommer_' . $listeId, $erreurs, [
                'nom' => $nouveauNom,
            ]);
            rediriger('inc/listes.php');
        }

        renommerListe($pdo, $listeId, $utilisateurId, $nouveauNom);
        ajouterMessage('La liste a été renommée en « ' . $nouveauNom . ' ».', 'succes');
        rediriger('inc/listes.php');
    }

    if ($action === 'supprimer') {
        $listeId = filter_input(INPUT_POST, 'liste_id', FILTER_VALIDATE_INT);

        if (!is_int($listeId) || $listeId <= 0 || !supprimerListe($pdo, $listeId, $utilisateurId)) {
            ajouterMessage('Liste introuvable ou accès non autorisé.', 'erreur');
            rediriger('inc/listes.php');
        }

        ajouterMessage('La liste et ses tâches ont été supprimées.', 'succes');
        rediriger('inc/listes.php');
    }

    ajouterMessage('Action non reconnue.', 'erreur');
    rediriger('inc/listes.php');
}

$pageTitle = 'Mes listes — Todo App';
$listesBrutes = trouverListesParUtilisateur($pdo, $utilisateurId);

$formAjout = recupererErreursFormulaire('liste_ajout');
$erreursAjout = $formAjout['erreurs'];
$nomAjout = $formAjout['saisies']['nom'] ?? '';
$couleurAjout = $formAjout['saisies']['couleur'] ?? '#3B82F6';
if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleurAjout) !== 1) {
    $couleurAjout = '#3B82F6';
}

$listes = [];
foreach ($listesBrutes as $liste) {
    $listeId = (int) $liste['id'];
    $nbTaches = (int) $liste['nb_taches'];
    $nbTerminees = (int) $liste['nb_taches_terminees'];
    $couleur = (string) ($liste['couleur'] ?? '#3B82F6');
    if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleur) !== 1) {
        $couleur = '#3B82F6';
    }

    $formRenommer = recupererErreursFormulaire('liste_renommer_' . $listeId);

    $listes[] = [
        'id'               => $listeId,
        'nom'              => (string) $liste['nom'],
        'nom_formulaire'   => $formRenommer['saisies']['nom'] ?? (string) $liste['nom'],
        'erreurs_renommer' => $formRenommer['erreurs'],
        'couleur'          => $couleur,
        'nb_taches'        => $nbTaches,
        'nb_terminees'     => $nbTerminees,
        'pourcentage'      => calculerPourcentageTerminees($nbTaches, $nbTerminees),
    ];
}

require_once __DIR__ . '/entete.php';
?>

<section class="lists-section">
    <div class="section-header">
        <h1>Mes listes</h1>
    </div>

    <div class="panel form-panel">
        <h2>Créer une nouvelle liste</h2>

        <?php if (!empty($erreursAjout)): ?>
            <div class="error-box" role="alert">
                <ul>
                    <?php foreach ($erreursAjout as $erreur): ?>
                        <li><?= e($erreur) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('inc/listes.php')) ?>" class="inline-form" novalidate>
            <input type="hidden" name="action" value="ajouter">

            <div class="form-group form-group-grow">
                <label for="nom-nouvelle-liste">Nom de la liste</label>
                <input
                    type="text"
                    id="nom-nouvelle-liste"
                    name="nom"
                    maxlength="100"
                    value="<?= e($nomAjout) ?>"
                    placeholder="Ex. : Projets persos"
                    required
                >
            </div>

            <div class="form-group form-group-color">
                <label for="couleur-nouvelle-liste">Couleur</label>
                <input
                    type="color"
                    id="couleur-nouvelle-liste"
                    name="couleur"
                    value="<?= e($couleurAjout) ?>"
                >
            </div>

            <button type="submit" class="btn btn-primary">Créer la liste</button>
        </form>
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
                        <a href="<?= e(url('inc/tache.php?id=' . $liste['id'])) ?>">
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

                    <?php if (!empty($liste['erreurs_renommer'])): ?>
                        <div class="error-box" role="alert">
                            <ul>
                                <?php foreach ($liste['erreurs_renommer'] as $erreur): ?>
                                    <li><?= e($erreur) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= e(url('inc/listes.php')) ?>" class="rename-form" novalidate>
                        <input type="hidden" name="action" value="renommer">
                        <input type="hidden" name="liste_id" value="<?= $liste['id'] ?>">
                        <label for="renommer-liste-<?= $liste['id'] ?>" class="sr-only">Nouveau nom</label>
                        <input
                            type="text"
                            id="renommer-liste-<?= $liste['id'] ?>"
                            name="nom"
                            maxlength="100"
                            value="<?= e($liste['nom_formulaire']) ?>"
                            required
                        >
                        <button type="submit" class="btn btn-secondary btn-sm">Renommer</button>
                    </form>

                    <div class="list-actions">
                        <a href="<?= e(url('inc/tache.php?id=' . $liste['id'])) ?>" class="btn btn-primary btn-sm">Consulter</a>

                        <form method="post" action="<?= e(url('inc/listes.php')) ?>" class="inline-action-form" onsubmit="return confirm('Supprimer cette liste et toutes ses tâches ?');">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="liste_id" value="<?= $liste['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
require_once __DIR__ . '/pied.php';
