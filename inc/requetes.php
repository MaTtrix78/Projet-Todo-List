<?php

declare(strict_types=1);

/**
 * Recherche un utilisateur par son identifiant.
 *
 * @return array<string, mixed>|null Les données de l'utilisateur ou null s'il n'existe pas.
 */
function trouverUtilisateurParIdentifiant(PDO $pdo, string $identifiant): ?array
{
    $sql = 'SELECT id, identifiant, email, mdp_hash, date_inscription
            FROM utilisateur
            WHERE identifiant = :identifiant
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['identifiant' => $identifiant]);
    $utilisateur = $stmt->fetch();

    return $utilisateur === false ? null : $utilisateur;
}

/**
 * Enregistre un nouvel utilisateur en base et retourne son identifiant.
 */
function creerUtilisateur(PDO $pdo, string $identifiant, string $mdpHash): int
{
    $sql = 'INSERT INTO utilisateur (identifiant, mdp_hash)
            VALUES (:identifiant, :mdp_hash)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'identifiant' => $identifiant,
        'mdp_hash'    => $mdpHash,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Retourne les listes d'un utilisateur avec le nombre total de tâches
 * et le nombre de tâches terminées pour chacune.
 *
 * @return array<int, array<string, mixed>>
 */
function trouverListesParUtilisateur(PDO $pdo, int $utilisateurId): array
{
    $sql = 'SELECT
                l.id,
                l.nom,
                l.couleur,
                l.date_creation,
                COUNT(t.id) AS nb_taches,
                COUNT(CASE WHEN t.statut = \'terminee\' THEN 1 END) AS nb_taches_terminees
            FROM liste l
            LEFT JOIN tache t ON t.liste_id = l.id
            WHERE l.utilisateur_id = :utilisateur_id
            GROUP BY l.id, l.nom, l.couleur, l.date_creation
            ORDER BY l.date_creation ASC, l.id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['utilisateur_id' => $utilisateurId]);

    return $stmt->fetchAll();
}

/**
 * Recherche une liste par son identifiant en vérifiant qu'elle appartient
 * bien à l'utilisateur connecté. Retourne null si inexistante ou non autorisée.
 *
 * @return array<string, mixed>|null
 */
function trouverListeParIdEtUtilisateur(PDO $pdo, int $listeId, int $utilisateurId): ?array
{
    $sql = 'SELECT id, nom, couleur, utilisateur_id, date_creation
            FROM liste
            WHERE id = :liste_id AND utilisateur_id = :utilisateur_id
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'liste_id'       => $listeId,
        'utilisateur_id' => $utilisateurId,
    ]);

    $liste = $stmt->fetch();

    return $liste === false ? null : $liste;
}

/**
 * Retourne toutes les tâches d'une liste donnée.
 *
 * @return array<int, array<string, mixed>>
 */
function trouverTachesParListe(PDO $pdo, int $listeId): array
{
    $sql = 'SELECT id, liste_id, titre, description, priorite, statut, echeance, position, date_creation
            FROM tache
            WHERE liste_id = :liste_id
            ORDER BY position ASC, id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['liste_id' => $listeId]);

    return $stmt->fetchAll();
}

/**
 * Crée une nouvelle liste pour l'utilisateur donné et retourne son identifiant.
 */
function creerListe(PDO $pdo, string $nom, int $utilisateurId, string $couleur = '#3B82F6'): int
{
    $sql = 'INSERT INTO liste (nom, couleur, utilisateur_id)
            VALUES (:nom, :couleur, :utilisateur_id)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'nom'            => $nom,
        'couleur'        => $couleur,
        'utilisateur_id' => $utilisateurId,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Renomme une liste appartenant à l'utilisateur connecté.
 */
function renommerListe(PDO $pdo, int $listeId, int $utilisateurId, string $nouveauNom): bool
{
    if (trouverListeParIdEtUtilisateur($pdo, $listeId, $utilisateurId) === null) {
        return false;
    }

    $sql = 'UPDATE liste
            SET nom = :nom
            WHERE id = :liste_id AND utilisateur_id = :utilisateur_id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'nom'            => $nouveauNom,
        'liste_id'       => $listeId,
        'utilisateur_id' => $utilisateurId,
    ]);

    return true;
}

/**
 * Supprime une liste appartenant à l'utilisateur connecté (supprime ses tâches en cascade).
 */
function supprimerListe(PDO $pdo, int $listeId, int $utilisateurId): bool
{
    $sql = 'DELETE FROM liste
            WHERE id = :liste_id AND utilisateur_id = :utilisateur_id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'liste_id'       => $listeId,
        'utilisateur_id' => $utilisateurId,
    ]);

    return $stmt->rowCount() > 0;
}

/**
 * Recherche une tâche par son identifiant en vérifiant par jointure
 * que sa liste appartient bien à l'utilisateur connecté.
 *
 * @return array<string, mixed>|null
 */
function trouverTacheParIdEtUtilisateur(PDO $pdo, int $tacheId, int $utilisateurId): ?array
{
    $sql = 'SELECT t.id, t.liste_id, t.titre, t.description, t.priorite, t.statut, t.echeance, t.position, t.date_creation
            FROM tache t
            INNER JOIN liste l ON l.id = t.liste_id
            WHERE t.id = :tache_id AND l.utilisateur_id = :utilisateur_id
            LIMIT 1';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'tache_id'       => $tacheId,
        'utilisateur_id' => $utilisateurId,
    ]);

    $tache = $stmt->fetch();

    return $tache === false ? null : $tache;
}

/**
 * Ajoute une nouvelle tâche dans une liste.
 */
function creerTache(
    PDO $pdo,
    int $listeId,
    string $titre,
    ?string $description,
    string $priorite,
    string $statut,
    ?string $echeance
): int {
    $sql = 'INSERT INTO tache (liste_id, titre, description, priorite, statut, echeance)
            VALUES (:liste_id, :titre, :description, :priorite, :statut, :echeance)';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'liste_id'    => $listeId,
        'titre'       => $titre,
        'description' => $description,
        'priorite'    => $priorite,
        'statut'      => $statut,
        'echeance'    => $echeance,
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * Modifie le statut d'une tâche en vérifiant par jointure
 * que sa liste appartient à l'utilisateur connecté.
 */
function changerStatutTache(PDO $pdo, int $tacheId, int $utilisateurId, string $nouveauStatut): bool
{
    if (trouverTacheParIdEtUtilisateur($pdo, $tacheId, $utilisateurId) === null) {
        return false;
    }

    $sql = 'UPDATE tache t
            INNER JOIN liste l ON l.id = t.liste_id
            SET t.statut = :statut
            WHERE t.id = :tache_id AND l.utilisateur_id = :utilisateur_id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'statut'         => $nouveauStatut,
        'tache_id'       => $tacheId,
        'utilisateur_id' => $utilisateurId,
    ]);

    return true;
}

/**
 * Supprime une tâche en vérifiant par jointure
 * que sa liste appartient à l'utilisateur connecté.
 */
function supprimerTache(PDO $pdo, int $tacheId, int $utilisateurId): bool
{
    $sql = 'DELETE t
            FROM tache t
            INNER JOIN liste l ON l.id = t.liste_id
            WHERE t.id = :tache_id AND l.utilisateur_id = :utilisateur_id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'tache_id'       => $tacheId,
        'utilisateur_id' => $utilisateurId,
    ]);

    return $stmt->rowCount() > 0;
}

/**
 * Compte le nombre total de listes appartenant à un utilisateur.
 */
function compterListesUtilisateur(PDO $pdo, int $utilisateurId): int
{
    $sql = 'SELECT COUNT(*)
            FROM liste
            WHERE utilisateur_id = :utilisateur_id';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['utilisateur_id' => $utilisateurId]);

    return (int) $stmt->fetchColumn();
}

/**
 * Compte les tâches d'un utilisateur regroupées par statut (COUNT + GROUP BY).
 *
 * @return array{a_faire: int, en_cours: int, terminee: int}
 */
function compterTachesParStatutUtilisateur(PDO $pdo, int $utilisateurId): array
{
    $compteurs = [
        'a_faire'  => 0,
        'en_cours' => 0,
        'terminee' => 0,
    ];

    $sql = 'SELECT t.statut, COUNT(t.id) AS total
            FROM tache t
            INNER JOIN liste l ON l.id = t.liste_id
            WHERE l.utilisateur_id = :utilisateur_id
            GROUP BY t.statut';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['utilisateur_id' => $utilisateurId]);

    foreach ($stmt->fetchAll() as $ligne) {
        $statut = (string) $ligne['statut'];
        if (isset($compteurs[$statut])) {
            $compteurs[$statut] = (int) $ligne['total'];
        }
    }

    return $compteurs;
}

/**
 * Retourne les N prochaines tâches non terminées avec échéance d'un utilisateur,
 * classées par échéance croissante.
 *
 * @return array<int, array<string, mixed>>
 */
function trouverProchainesTachesUtilisateur(PDO $pdo, int $utilisateurId, int $limite = 5): array
{
    $sql = 'SELECT
                t.id,
                t.liste_id,
                t.titre,
                t.priorite,
                t.statut,
                t.echeance,
                l.nom AS liste_nom,
                l.couleur AS liste_couleur
            FROM tache t
            INNER JOIN liste l ON l.id = t.liste_id
            WHERE l.utilisateur_id = :utilisateur_id
              AND t.statut <> \'terminee\'
              AND t.echeance IS NOT NULL
            ORDER BY t.echeance ASC, t.id ASC
            LIMIT :limite';

    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':utilisateur_id', $utilisateurId, PDO::PARAM_INT);
    $stmt->bindValue(':limite', max(1, $limite), PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}
