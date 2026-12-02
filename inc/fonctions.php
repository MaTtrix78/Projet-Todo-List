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
 * Construit une URL absolue depuis la racine du projet, que la page courante
 * soit à la racine (index.php) ou dans le dossier inc/.
 */
function url(string $chemin = ''): string
{
    $scriptDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
    if (basename($scriptDir) === 'inc') {
        $scriptDir = str_replace('\\', '/', dirname($scriptDir));
    }

    if ($scriptDir === '.' || $scriptDir === '/') {
        $base = '';
    } else {
        $base = rtrim($scriptDir, '/');
    }

    $chemin = ltrim($chemin, '/');

    return $base . '/' . $chemin;
}

/**
 * Effectue une redirection HTTP puis arrête l'exécution du script.
 */
function rediriger(string $url): void
{
    if (!str_starts_with($url, 'http://') && !str_starts_with($url, 'https://') && !str_starts_with($url, '/')) {
        $url = url($url);
    }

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
        rediriger('inc/connexion.php');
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

/**
 * Valide et convertit une date d'échéance issue d'un formulaire vers le format SQL.
 * Retourne false si la chaîne n'est pas vide et a un format invalide.
 */
function parserEcheance(string $valeur): string|null|false
{
    $valeur = trim($valeur);
    if ($valeur === '') {
        return null;
    }

    $formats = ['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d'];
    foreach ($formats as $format) {
        $date = DateTimeImmutable::createFromFormat('!' . $format, $valeur);
        $erreurs = DateTimeImmutable::getLastErrors();
        $aucuneErreur = ($erreurs === false)
            || ($erreurs['warning_count'] === 0 && $erreurs['error_count'] === 0);

        if ($date !== false && $aucuneErreur) {
            if ($format === 'Y-m-d') {
                return $date->format('Y-m-d') . ' 23:59:00';
            }

            return $date->format('Y-m-d H:i:s');
        }
    }

    return false;
}

/**
 * Enregistre les erreurs et saisies d'un formulaire en session pour réaffichage après redirection.
 *
 * @param array<int, string>    $erreurs
 * @param array<string, string> $saisies
 */
function definirErreursFormulaire(string $cle, array $erreurs, array $saisies = []): void
{
    if (!isset($_SESSION['formulaires_erreurs']) || !is_array($_SESSION['formulaires_erreurs'])) {
        $_SESSION['formulaires_erreurs'] = [];
    }

    $_SESSION['formulaires_erreurs'][$cle] = [
        'erreurs' => $erreurs,
        'saisies' => $saisies,
    ];
}

/**
 * Récupère puis supprime de la session les erreurs et saisies d'un formulaire donné.
 *
 * @return array{erreurs: array<int, string>, saisies: array<string, string>}
 */
function recupererErreursFormulaire(string $cle): array
{
    $vide = ['erreurs' => [], 'saisies' => []];

    if (
        empty($_SESSION['formulaires_erreurs'])
        || !is_array($_SESSION['formulaires_erreurs'])
        || !isset($_SESSION['formulaires_erreurs'][$cle])
        || !is_array($_SESSION['formulaires_erreurs'][$cle])
    ) {
        return $vide;
    }

    $donnees = $_SESSION['formulaires_erreurs'][$cle];
    unset($_SESSION['formulaires_erreurs'][$cle]);

    return [
        'erreurs' => is_array($donnees['erreurs'] ?? null) ? $donnees['erreurs'] : [],
        'saisies' => is_array($donnees['saisies'] ?? null) ? $donnees['saisies'] : [],
    ];
}

/**
 * Retourne les options de tri autorisées pour les tâches.
 *
 * @return array<string, string>
 */
function getOptionsTri(): array
{
    return [
        'defaut'        => 'Ordre par défaut',
        'titre'         => 'Titre (A → Z)',
        'echeance'      => 'Échéance (plus proche)',
        'date_creation' => 'Date de création (plus récente)',
    ];
}

/**
 * Filtre (statut, priorité, mot-clé dans le titre) et trie un tableau de tâches en PHP.
 *
 * @param array<int, array<string, mixed>> $taches
 *
 * @return array<int, array<string, mixed>>
 */
function filtrerEtTrierTaches(
    array $taches,
    string $statut = '',
    string $priorite = '',
    string $motCle = '',
    string $tri = 'defaut'
): array {
    $statutsAutorises = getLibellesStatuts();
    if ($statut !== '' && !isset($statutsAutorises[$statut])) {
        $statut = '';
    }

    $prioritesAutorisees = getLibellesPriorites();
    if ($priorite !== '' && !isset($prioritesAutorisees[$priorite])) {
        $priorite = '';
    }

    $motCleNormalise = mb_strtolower(trim($motCle), 'UTF-8');

    $tachesFiltrees = array_values(array_filter(
        $taches,
        static function (array $tache) use ($statut, $priorite, $motCleNormalise): bool {
            if ($statut !== '' && (string) ($tache['statut'] ?? '') !== $statut) {
                return false;
            }

            if ($priorite !== '' && (string) ($tache['priorite'] ?? '') !== $priorite) {
                return false;
            }

            if ($motCleNormalise !== '') {
                $titreNormalise = mb_strtolower((string) ($tache['titre'] ?? ''), 'UTF-8');
                if (!str_contains($titreNormalise, $motCleNormalise)) {
                    return false;
                }
            }

            return true;
        }
    ));

    $comparateur = match ($tri) {
        'titre' => static fn (array $a, array $b): int => strcasecmp(
            (string) ($a['titre'] ?? ''),
            (string) ($b['titre'] ?? '')
        ),
        'echeance' => static function (array $a, array $b): int {
            $echeanceA = $a['echeance'] ?? null;
            $echeanceB = $b['echeance'] ?? null;

            if ($echeanceA === $echeanceB) {
                return 0;
            }
            if ($echeanceA === null || $echeanceA === '') {
                return 1;
            }
            if ($echeanceB === null || $echeanceB === '') {
                return -1;
            }

            return strcmp((string) $echeanceA, (string) $echeanceB);
        },
        'date_creation' => static fn (array $a, array $b): int => strcmp(
            (string) ($b['date_creation'] ?? ''),
            (string) ($a['date_creation'] ?? '')
        ),
        default => static fn (array $a, array $b): int => ((int) ($a['position'] ?? 0) <=> (int) ($b['position'] ?? 0))
            ?: ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0)),
    };

    usort($tachesFiltrees, $comparateur);

    return $tachesFiltrees;
}
