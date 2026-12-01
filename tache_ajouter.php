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

$liste = trouverListeParIdEtUtilisateur($pdo, $listeId, $utilisateurId);
if ($liste === null) {
    ajouterMessage('Liste introuvable ou accès non autorisé.', 'erreur');
    rediriger('listes.php');
}

$titre = trim((string) ($_POST['titre'] ?? ''));
$descriptionBrute = trim((string) ($_POST['description'] ?? ''));
$priorite = (string) ($_POST['priorite'] ?? 'moyenne');
$statut = (string) ($_POST['statut'] ?? 'a_faire');
$echeanceBrute = trim((string) ($_POST['echeance'] ?? ''));

$prioritesAutorisees = getLibellesPriorites();
$statutsAutorises = getLibellesStatuts();
$erreurs = [];

if ($titre === '') {
    $erreurs[] = 'Le titre de la tâche est obligatoire.';
} elseif (mb_strlen($titre, 'UTF-8') > 150) {
    $erreurs[] = 'Le titre de la tâche ne doit pas dépasser 150 caractères.';
}

if (!isset($prioritesAutorisees[$priorite])) {
    $erreurs[] = 'La priorité sélectionnée est invalide.';
}

if (!isset($statutsAutorises[$statut])) {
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
    rediriger('liste.php?id=' . $listeId);
}

$description = $descriptionBrute === '' ? null : $descriptionBrute;
creerTache($pdo, $listeId, $titre, $description, $priorite, $statut, $echeanceSql);

ajouterMessage('La tâche « ' . $titre . ' » a été ajoutée.', 'succes');
rediriger('liste.php?id=' . $listeId);
