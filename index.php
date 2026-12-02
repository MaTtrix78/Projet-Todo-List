<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';

$pageTitle = 'Accueil — Todo App';
$estConnecte = estConnecte();
$utilisateurConnecte = getUtilisateurIdentifiant();

$nbListes = 0;
$nbTotalTaches = 0;
$tachesParStatut = [
    'a_faire'  => 0,
    'en_cours' => 0,
    'terminee' => 0,
];
$prochainesTaches = [];

if ($estConnecte) {
    $utilisateurId = (int) getUtilisateurId();
    $nbListes = compterListesUtilisateur($pdo, $utilisateurId);
    $tachesParStatut = compterTachesParStatutUtilisateur($pdo, $utilisateurId);
    $nbTotalTaches = array_sum($tachesParStatut);

    foreach (trouverProchainesTachesUtilisateur($pdo, $utilisateurId, 5) as $tache) {
        $statut = (string) $tache['statut'];
        $priorite = (string) $tache['priorite'];
        $couleur = (string) ($tache['liste_couleur'] ?? '#3B82F6');
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $couleur) !== 1) {
            $couleur = '#3B82F6';
        }

        $prochainesTaches[] = [
            'id'               => (int) $tache['id'],
            'liste_id'         => (int) $tache['liste_id'],
            'liste_nom'        => (string) $tache['liste_nom'],
            'liste_couleur'    => $couleur,
            'titre'            => (string) $tache['titre'],
            'statut'           => $statut,
            'statut_libelle'   => libelleStatut($statut),
            'priorite'         => $priorite,
            'priorite_libelle' => libellePriorite($priorite),
            'echeance'         => formaterDate((string) $tache['echeance']),
        ];
    }
}

require_once __DIR__ . '/inc/entete.php';
?>

<?php if ($estConnecte && $utilisateurConnecte !== null): ?>
    <section class="dashboard-section">
        <div class="section-header">
            <div>
                <h1>Tableau de bord</h1>
                <p class="dashboard-subtitle">
                    Bienvenue, <strong><?= e($utilisateurConnecte) ?></strong>. Voici l'état de vos tâches.
                </p>
            </div>
            <a href="<?= e(url('inc/listes.php')) ?>" class="btn btn-primary">Voir mes listes</a>
        </div>

        <div class="stats-grid">
            <article class="stat-card">
                <span class="stat-label">Mes listes</span>
                <strong class="stat-value"><?= $nbListes ?></strong>
            </article>

            <article class="stat-card">
                <span class="stat-label">Total des tâches</span>
                <strong class="stat-value"><?= $nbTotalTaches ?></strong>
            </article>

            <article class="stat-card stat-card-todo">
                <span class="stat-label"><?= e(libelleStatut('a_faire')) ?></span>
                <strong class="stat-value"><?= $tachesParStatut['a_faire'] ?></strong>
            </article>

            <article class="stat-card stat-card-progress">
                <span class="stat-label"><?= e(libelleStatut('en_cours')) ?></span>
                <strong class="stat-value"><?= $tachesParStatut['en_cours'] ?></strong>
            </article>

            <article class="stat-card stat-card-done">
                <span class="stat-label"><?= e(libelleStatut('terminee')) ?></span>
                <strong class="stat-value"><?= $tachesParStatut['terminee'] ?></strong>
            </article>
        </div>

        <section class="panel upcoming-panel">
            <h2>5 prochaines tâches à échéance</h2>

            <?php if (empty($prochainesTaches)): ?>
                <p class="empty-inline">Aucune tâche non terminée avec échéance à venir.</p>
            <?php else: ?>
                <ul class="task-list">
                    <?php foreach ($prochainesTaches as $tache): ?>
                        <li class="task-item task-status-<?= e($tache['statut']) ?>" style="border-left: 4px solid <?= e($tache['liste_couleur']) ?>;">
                            <div class="task-main">
                                <h3 class="task-title"><?= e($tache['titre']) ?></h3>
                                <p class="task-list-ref">
                                    Liste :
                                    <a href="<?= e(url('inc/tache.php?id=' . $tache['liste_id'])) ?>">
                                        <?= e($tache['liste_nom']) ?>
                                    </a>
                                </p>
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
    </section>
<?php else: ?>
    <section class="home-empty">
        <h1>Bienvenue sur Todo App</h1>
        <p>
            Organisez vos listes de tâches, suivez vos priorités et respectez vos échéances en toute simplicité.
        </p>
        <p class="home-cta">
            <a href="<?= e(url('inc/connexion.php')) ?>" class="btn btn-primary">Se connecter</a>
            <a href="<?= e(url('inc/inscription.php')) ?>" class="btn btn-secondary">Créer un compte</a>
        </p>
    </section>
<?php endif; ?>

<?php
require_once __DIR__ . '/inc/pied.php';
