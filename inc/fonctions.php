<?php

declare(strict_types=1);

/**
 * Échappe une chaîne pour un affichage sécurisé en HTML (protection XSS).
 */
function e(string $texte): string
{
    return htmlspecialchars($texte, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Indique si un utilisateur est actuellement connecté.
 */
function estConnecte(): bool
{
    return isset($_SESSION['utilisateur_id'], $_SESSION['utilisateur_identifiant']);
}

/**
 * Retourne l'id de l'utilisateur connecté, ou null sinon.
 */
function getUtilisateurId(): ?int
{
    return isset($_SESSION['utilisateur_id']) ? (int) $_SESSION['utilisateur_id'] : null;
}

/**
 * Retourne l'identifiant (nom d'utilisateur) connecté, ou null sinon.
 */
function getUtilisateurIdentifiant(): ?string
{
    return isset($_SESSION['utilisateur_identifiant']) ? (string) $_SESSION['utilisateur_identifiant'] : null;
}

/**
 * Effectue une redirection HTTP puis arrête l'exécution du script.
 */
function rediriger(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Réserve une page aux utilisateurs connectés.
 * Redirige vers la page de connexion avec un message si le visiteur n'est pas connecté.
 */
function exigerConnexion(): void
{
    if (!estConnecte()) {
        ajouterMessage('Veuillez vous connecter pour accéder à cette page.', 'erreur');
        rediriger('connexion.php');
    }
}

/**
 * Enregistre un message flash dans la session pour la page suivante.
 */
function ajouterMessage(string $texte, string $type = 'succes'): void
{
    if (!isset($_SESSION['messages_flash']) || !is_array($_SESSION['messages_flash'])) {
        $_SESSION['messages_flash'] = [];
    }

    $_SESSION['messages_flash'][] = [
        'type'  => $type,
        'texte' => $texte,
    ];
}

/**
 * Récupère les messages flash de la session et les supprime aussitôt
 * afin qu'ils ne soient affichés qu'une seule fois.
 *
 * @return array<int, array{type: string, texte: string}>
 */
function recupererMessages(): array
{
    if (empty($_SESSION['messages_flash']) || !is_array($_SESSION['messages_flash'])) {
        return [];
    }

    $messages = $_SESSION['messages_flash'];
    unset($_SESSION['messages_flash']);

    return $messages;
}

/**
 * Retourne les statuts autorisés et leurs libellés lisibles.
 *
 * @return array<string, string>
 */
function getLibellesStatuts(): array
{
    return [
        'a_faire'  => 'À faire',
        'en_cours' => 'En cours',
        'terminee' => 'Terminée',
    ];
}

/**
 * Retourne les priorités autorisées et leurs libellés lisibles.
 *
 * @return array<string, string>
 */
function getLibellesPriorites(): array
{
    return [
        'basse'   => 'Basse',
        'moyenne' => 'Moyenne',
        'haute'   => 'Haute',
        'urgente' => 'Urgente',
    ];
}

/**
 * Retourne le libellé lisible d'un statut.
 */
function libelleStatut(string $statut): string
{
    $libelles = getLibellesStatuts();

    return $libelles[$statut] ?? $statut;
}

/**
 * Retourne le libellé lisible d'une priorité.
 */
function libellePriorite(string $priorite): string
{
    $libelles = getLibellesPriorites();

    return $libelles[$priorite] ?? $priorite;
}

/**
 * Calcule le pourcentage arrondi de tâches terminées.
 */
function calculerPourcentageTerminees(int $nbTotal, int $nbTerminees): int
{
    if ($nbTotal <= 0) {
        return 0;
    }

    return (int) round(($nbTerminees / $nbTotal) * 100);
}

/**
 * Formate une date SQL (Y-m-d H:i:s) en format français lisible.
 */
function formaterDate(?string $dateSql): string
{
    if ($dateSql === null || $dateSql === '') {
        return 'Aucune';
    }

    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dateSql);
    if ($date === false) {
        return $dateSql;
    }

    return $date->format('d/m/Y à H:i');
}
