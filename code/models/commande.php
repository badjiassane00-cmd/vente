<?php
function allCommande():array{

    $pdo = connexionDB();

    $sql = "SELECT 
   
    a.refBL || ' ' || a.id AS REF_BL,
    f.nom AS FOURNISSEUR,

    SUM(la.prixAchatReel * la.qteAppro) AS VALEUR_FACTUREE,

    COALESCE(SUM(la.prixAchatReel * la.qteRecue), 0) AS VALEUR_RECEPTIONNEE,

    CASE
        WHEN SUM(la.prixAchatReel * la.qteAppro) =
             COALESCE(SUM(la.prixAchatReel * la.qteRecue), 0)
        THEN 'CONCORDE'
        ELSE CONCAT(
            'ECART - ',
            SUM(la.prixAchatReel * la.qteAppro) -
            COALESCE(SUM(la.prixAchatReel * la.qteRecue), 0) ,'F'
        )
    END AS DIAGNOSTIC

FROM Approvisionnements a
JOIN fournisseurs f
    ON a.fournisseur_id = f.id
JOIN ligneAppro la
    ON la.approvisionnement_id = a.id

GROUP BY a.id, a.refBL, f.nom, a.date
ORDER BY a.date DESC;";

    $datas = query($pdo, $sql, false);

    $pdo = null;

    return $datas;
}

function bordereauxReceptionnes(): array {

    $pdo = connexionDB();

    $sql = "SELECT
    a.id,
    a.refBL AS REF_BL,
    a.date AS DATE_APPRO,
    f.nom AS FOURNISSEUR,
    SUM(la.prixAchatReel * la.qteRecue) AS TOTAL,
    COUNT(la.id) AS NB_LIGNES

FROM Approvisionnements a
JOIN fournisseurs f
    ON a.fournisseur_id = f.id
JOIN statuts s
    ON a.statut_id = s.id
JOIN ligneAppro la
    ON la.approvisionnement_id = a.id

WHERE s.nom = 'RECEPTIONNER'

GROUP BY a.id, a.refBL, a.date, f.nom
ORDER BY a.date DESC";

    $datas = query($pdo, $sql, false);

    $pdo = null;

    return $datas;
}

function lignesBordereauxReceptionnes(): array {

    $pdo = connexionDB();

    $sql = "SELECT
    la.approvisionnement_id,
    ar.libelle,
    la.qteRecue AS QTE_RECUE,
    la.prixAchatReel AS PRIX_ACHAT_REEL

FROM ligneAppro la
JOIN Approvisionnements a
    ON a.id = la.approvisionnement_id
JOIN statuts s
    ON a.statut_id = s.id
JOIN articles ar
    ON ar.id = la.article_id

WHERE s.nom = 'RECEPTIONNER'

ORDER BY la.id";

    $datas = query($pdo, $sql, false);

    $pdo = null;

    return $datas;
}

function bordereauxEnCours(): array {

    $pdo = connexionDB();

    $sql = "SELECT
    a.id,
    a.refBL AS REF_BL,
    a.date AS DATE_APPRO,
    f.nom AS FOURNISSEUR,
    SUM(la.prixAchatReel * la.qteAppro) AS TOTAL,
    COUNT(la.id) AS NB_LIGNES

FROM Approvisionnements a
JOIN fournisseurs f
    ON a.fournisseur_id = f.id
JOIN statuts s
    ON a.statut_id = s.id
JOIN ligneAppro la
    ON la.approvisionnement_id = a.id

WHERE s.nom = 'EN COURS'

GROUP BY a.id, a.refBL, a.date, f.nom
ORDER BY a.date DESC";

    $datas = query($pdo, $sql, false);

    $pdo = null;

    return $datas;
}

function lignesBordereauxEnCours(): array {

    $pdo = connexionDB();

    $sql = "SELECT
    la.id AS LIGNE_ID,
    la.approvisionnement_id,
    la.article_id,
    ar.libelle,
    la.qteAppro AS QTE_APPRO,
    la.prixAchatReel AS PRIX_ACHAT_REEL

FROM ligneAppro la
JOIN Approvisionnements a
    ON a.id = la.approvisionnement_id
JOIN statuts s
    ON a.statut_id = s.id
JOIN articles ar
    ON ar.id = la.article_id

WHERE s.nom = 'EN COURS'

ORDER BY la.id";

    $datas = query($pdo, $sql, false);

    $pdo = null;

    return $datas;
}

function confirmerReception(int $approvisionnementId, array $lignes): void {

    $pdo = connexionDB();

    $pdo->beginTransaction();

    foreach ($lignes as $ligneId => $ligne) {

        $sqlLigne = "UPDATE ligneAppro SET qteRecue = :qte_recue, prixAchatReel = :prix_achat_reel WHERE id = :ligne_id";

        executeUpdate($pdo, $sqlLigne, [
            'qte_recue' => $ligne['qte_recue'],
            'prix_achat_reel' => $ligne['prix_achat_reel'],
            'ligne_id' => $ligneId
        ]);

        $sqlStock = "UPDATE articles SET qteStock = qteStock + :qte WHERE id = :article_id";

        executeUpdate($pdo, $sqlStock, [
            'qte' => $ligne['qte_recue'],
            'article_id' => $ligne['article_id']
        ]);
    }

    $sqlStatut = "SELECT id FROM statuts WHERE nom = :nom";

    $statut = executeQuery($pdo, $sqlStatut, ['nom' => 'RECEPTIONNER']);

    $statutId = $statut['id'];

    $sqlAppro = "UPDATE Approvisionnements SET statut_id = :statut_id WHERE id = :approvisionnement_id";

    executeUpdate($pdo, $sqlAppro, [
        'statut_id' => $statutId,
        'approvisionnement_id' => $approvisionnementId
    ]);

    $pdo->commit();

    $pdo = null;
}

function enregistrerLignesAppro(PDO $pdo, int $approvisionnementId, array $panier): void {

    foreach ($panier as $item) {

        $sqlLigne = "INSERT INTO ligneAppro (approvisionnement_id, article_id, prixAchatReel, qteAppro, qteRecue) VALUES (:approvisionnement_id, :article_id, :prixAchatReel, :qteAppro, :qteRecue)";

        executeUpdate($pdo, $sqlLigne, [
            'approvisionnement_id' => $approvisionnementId,
            'article_id' => $item['article_id'],
            'prixAchatReel' => $item['prixAchat'],
            'qteAppro' => $item['qte'],
            'qteRecue' => 0
        ]);
    }
}

function creerApprovisionnement(int $fournisseurId, string $refBL, array $panier): void {

    $pdo = connexionDB();

    $pdo->beginTransaction();

    $sqlStatut = "SELECT id FROM statuts WHERE nom = :nom";

    $statut = executeQuery($pdo, $sqlStatut, ['nom' => 'EN COURS']);

    $statutId = $statut['id'];

    $sqlAppro = "INSERT INTO Approvisionnements (refBL, date, fournisseur_id, statut_id) VALUES (:refBL, NOW(), :fournisseur_id, :statut_id) RETURNING id";

    $statement = prepare($pdo, $sqlAppro, [
        'refBL' => $refBL,
        'fournisseur_id' => $fournisseurId,
        'statut_id' => $statutId
    ]);

    $approvisionnementId = $statement->fetchColumn();

    enregistrerLignesAppro($pdo, $approvisionnementId, $panier);

    $pdo->commit();

    $pdo = null;
}