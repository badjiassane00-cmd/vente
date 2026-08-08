<?php

function articlesEnAlerte(): array {

    $pdo = connexionDB();

    $sql = "SELECT
    a.id,
    a.libelle,
    a.qteStock,
    f.nom AS fournisseur

FROM articles a
JOIN fournisseurs f
    ON a.fournisseur_id = f.id

WHERE a.qteStock <= 10

ORDER BY a.qteStock ASC;";

    $datas = query($pdo, $sql, false);

    $pdo = null;

    return $datas;
}

function allArticles(): array {

    $pdo = connexionDB();

    $sql = "SELECT id, libelle, prixAchat FROM articles ORDER BY libelle";

    $datas = query($pdo, $sql, false);

    $pdo = null;

    return $datas;
}

function getArticle(int $id): array {

    $pdo = connexionDB();

    $sql = "SELECT id, libelle, prixAchat FROM articles WHERE id = :id";

    $article = executeQuery($pdo, $sql, ['id' => $id]);

    $pdo = null;

    return $article;
}