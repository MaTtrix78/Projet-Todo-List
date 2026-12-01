<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';

exigerConnexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ajouterMessage('Méthode non autorisée.', 'erreur');
    rediriger('listes.php');
}

$utilisateurId = (int) getUtilisateurId();
$listeId = filter_input(INPUT_POST, 'liste_id', FILTER_VALIDATE_INT);

if (!is_int($listeId) || $listeId <= 0) {
    ajouterMessage('Liste introuvable.', 'erreur');
    rediriger('listes.php');
}

if (!supprimerListe($pdo, $listeId, $utilisateurId)) {
    ajouterMessage('Liste introuvable ou accès non autorisé.', 'erreur');
    rediriger('listes.php');
}

ajouterMessage('La liste et ses tâches ont été supprimées.', 'succes');
rediriger('listes.php');
