<?php

declare(strict_types=1);

require_once __DIR__ . '/inc/init.php';

exigerConnexion();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ajouterMessage('Méthode non autorisée.', 'erreur');
    rediriger('listes.php');
}

$utilisateurId = (int) getUtilisateurId();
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
    rediriger('listes.php');
}

creerListe($pdo, $nom, $utilisateurId, $couleur);
ajouterMessage('La liste « ' . $nom . ' » a été créée.', 'succes');
rediriger('listes.php');
