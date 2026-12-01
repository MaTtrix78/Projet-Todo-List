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
$nouveauNom = trim((string) ($_POST['nom'] ?? ''));
$retour = (string) ($_POST['retour'] ?? 'listes');

if (!is_int($listeId) || $listeId <= 0) {
    ajouterMessage('Liste introuvable.', 'erreur');
    rediriger('listes.php');
}

$liste = trouverListeParIdEtUtilisateur($pdo, $listeId, $utilisateurId);
if ($liste === null) {
    ajouterMessage('Liste introuvable ou accès non autorisé.', 'erreur');
    rediriger('listes.php');
}

$urlRetour = $retour === 'liste' ? 'liste.php?id=' . $listeId : 'listes.php';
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
    rediriger($urlRetour);
}

renommerListe($pdo, $listeId, $utilisateurId, $nouveauNom);
ajouterMessage('La liste a été renommée en « ' . $nouveauNom . ' ».', 'succes');
rediriger($urlRetour);
