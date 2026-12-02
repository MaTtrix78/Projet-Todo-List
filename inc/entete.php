<?php

declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Todo App';
$utilisateurConnecte = getUtilisateurIdentifiant();
$messagesFlash = recupererMessages();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(url('css/style.css')) ?>">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= e(url('index.php')) ?>" class="brand">Todo App</a>

            <nav class="main-nav" aria-label="Navigation principale">
                <ul class="nav-list">
                    <li><a href="<?= e(url('index.php')) ?>">Accueil</a></li>
                    <?php if ($utilisateurConnecte !== null): ?>
                        <li><a href="<?= e(url('inc/listes.php')) ?>">Mes listes</a></li>
                        <li class="nav-user">Connecté : <strong><?= e($utilisateurConnecte) ?></strong></li>
                        <li><a href="<?= e(url('inc/deconnexion.php')) ?>">Déconnexion</a></li>
                    <?php else: ?>
                        <li><a href="<?= e(url('inc/connexion.php')) ?>">Connexion</a></li>
                        <li><a href="<?= e(url('inc/inscription.php')) ?>">Inscription</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="site-main">
        <div class="container">
            <?php if (!empty($messagesFlash)): ?>
                <div class="flash-container">
                    <?php foreach ($messagesFlash as $message): ?>
                        <div class="flash-message flash-<?= e($message['type']) ?>" role="alert">
                            <?= e($message['texte']) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
