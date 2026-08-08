<?php

function enregistrerFournisseur(string $nom, string $telephone, string $adresse): int {

    $pdo = connexionDB();

    $sql = "INSERT INTO fournisseurs (nom, telephone, adresse) VALUES (:nom, :telephone, :adresse)";

    $id = executeUpdate($pdo, $sql, [
        'nom' => $nom,
        'telephone' => $telephone,
        'adresse' => $adresse
    ]);

    $pdo = null;

    return $id;
}

function allFournisseurs(): array {

    $pdo = connexionDB();

    $sql = "SELECT id, nom FROM fournisseurs ORDER BY nom";

    $datas = query($pdo, $sql, false);

    $pdo = null;

    return $datas;
}
