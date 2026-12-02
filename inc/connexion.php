<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

if (estConnecte()) {
    rediriger('index.php');
}

$pageTitle = 'Connexion — Todo App';
$identifiant = '';
$erreurs = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim((string) ($_POST['identifiant'] ?? ''));
    $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');

    if ($identifiant === '' || $motDePasse === '') {
        $erreurs[] = 'Identifiant ou mot de passe incorrect.';
    } else {
        $utilisateur = trouverUtilisateurParIdentifiant($pdo, $identifiant);

        if ($utilisateur === null || !password_verify($motDePasse, (string) $utilisateur['mdp_hash'])) {
            $erreurs[] = 'Identifiant ou mot de passe incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION['utilisateur_id'] = (int) $utilisateur['id'];
            $_SESSION['utilisateur_identifiant'] = (string) $utilisateur['identifiant'];

            ajouterMessage('Connexion réussie. Bienvenue, ' . $utilisateur['identifiant'] . ' !', 'succes');
            rediriger('index.php');
        }
    }
}

require_once __DIR__ . '/entete.php';
?>

<section class="auth-section">
    <h1>Connexion</h1>

    <?php if (!empty($erreurs)): ?>
        <div class="error-box" role="alert">
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('inc/connexion.php')) ?>" class="auth-form" novalidate>
        <div class="form-group">
            <label for="identifiant">Identifiant</label>
            <input
                type="text"
                id="identifiant"
                name="identifiant"
                value="<?= e($identifiant) ?>"
                required
                autocomplete="username"
            >
        </div>

        <div class="form-group">
            <label for="mot_de_passe">Mot de passe</label>
            <input
                type="password"
                id="mot_de_passe"
                name="mot_de_passe"
                required
                autocomplete="current-password"
            >
        </div>

        <button type="submit" class="btn btn-primary">Se connecter</button>
    </form>

    <p class="auth-switch">
        Pas encore de compte ? <a href="<?= e(url('inc/inscription.php')) ?>">Créer un compte</a>
    </p>
</section>

<?php
require_once __DIR__ . '/pied.php';
