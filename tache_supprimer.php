<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';

exigerConnexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ajouterMessage('Méthode non autorisée.', 'erreur');
    rediriger('listes.php');
}

$utilisateurId = (int) getUtilisateurId();
$tacheId = filter_input(INPUT_POST, 'tache_id', FILTER_VALIDATE_INT);

if (!is_int($tacheId) || $tacheId <= 0) {
    ajouterMessage('Tâche introuvable.', 'erreur');
    rediriger('listes.php');
}

$tache = trouverTacheParIdEtUtilisateur($pdo, $tacheId, $utilisateurId);
if ($tache === null) {
    ajouterMessage('Tâche introuvable ou accès non autorisé.', 'erreur');
    rediriger('listes.php');
}

$listeId = (int) $tache['liste_id'];
supprimerTache($pdo, $tacheId, $utilisateurId);

ajouterMessage('La tâche « ' . (string) $tache['titre'] . ' » a été supprimée.', 'succes');
rediriger('liste.php?id=' . $listeId);
