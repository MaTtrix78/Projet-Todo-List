<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

if (estConnecte()) {
    rediriger('index.php');
}

$pageTitle = 'Inscription — Todo App';
$identifiant = '';
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim((string) ($_POST['identifiant'] ?? ''));
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    if ($identifiant === '') {
        $erreurs[] = 'L\'identifiant est obligatoire.';
    } elseif (mb_strlen($identifiant, 'UTF-8') > 50) {
        $erreurs[] = 'L\'identifiant ne doit pas dépasser 50 caractères.';
    } elseif (trouverUtilisateurParIdentifiant($pdo, $identifiant) !== null) {
        $erreurs[] = 'Cet identifiant est déjà utilisé.';
    }

    if (strlen($motDePasse) < 8) {
        $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
    }

    if (empty($erreurs)) {
        $mdpHash = password_hash($motDePasse, PASSWORD_DEFAULT);
        creerUtilisateur($pdo, $identifiant, $mdpHash);

        ajouterMessage('Votre compte a bien été créé. Vous pouvez maintenant vous connecter.', 'succes');
        rediriger('inc/connexion.php');
    }
}

require_once __DIR__ . '/entete.php';
?>

<section class="auth-section">
    <h1>Créer un compte</h1>

    <?php if (!empty($erreurs)): ?>
        <div class="error-box" role="alert">
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('inc/inscription.php')) ?>" class="auth-form" novalidate>
        <div class="form-group">
            <label for="identifiant">Identifiant</label>
            <input
                type="text"
                id="identifiant"
                name="identifiant"
                maxlength="50"
                value="<?= e($identifiant) ?>"
                required
                autocomplete="username"
            >
        </div>

        <div class="form-group">
            <label for="mot_de_passe">Mot de passe (8 caractères minimum)</label>
            <input
                type="password"
                id="mot_de_passe"
                name="mot_de_passe"
                minlength="8"
                required
                autocomplete="new-password"
            >
        </div>

        <button type="submit" class="btn btn-primary">S'inscrire</button>
    </form>

    <p class="auth-switch">
        Déjà inscrit ? <a href="<?= e(url('inc/connexion.php')) ?>">Se connecter</a>
    </p>
</section>

<?php
require_once __DIR__ . '/pied.php';
