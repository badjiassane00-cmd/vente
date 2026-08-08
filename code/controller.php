<?php
require_once __DIR__."/models/commande.php";
require_once __DIR__."/models/article.php";
require_once __DIR__."/models/fournisseur.php";

function listerCommande(): void {
   
       $commandes = allCommande();
       $articlesAlerte = articlesEnAlerte();
       $articles = allArticles();
       $fournisseurs = allFournisseurs();
       $panierAppro = $_SESSION['panier_appro'] ?? [];
       $bordereauxReceptionnes = bordereauxReceptionnes();
       $lignesReceptionnes = lignesBordereauxReceptionnes();
       $bordereauxEnCours = bordereauxEnCours();
       $lignesEnCours = lignesBordereauxEnCours();
    //    var_dump($lignesEnCours);
    //    die;
    require_once __DIR__."/views/approvisionnement.html.php";
}

function creerFournisseur(): void {

    $nom = $_POST['nom'] ?? '';
    $telephone = $_POST['telephone'] ?? '';
    $adresse = $_POST['adresse'] ?? '';

    enregistrerFournisseur($nom, $telephone, $adresse);

    header("Location: /");
    exit;
}

function ajouterArticlePanier(): void {

    $articleId = (int) ($_POST['article_id'] ?? 0);
    $qte = (int) ($_POST['qte'] ?? 0);

    if ($articleId > 0 && $qte > 0) {

        $article = getArticle($articleId);

        if (!isset($_SESSION['panier_appro'])) {
            $_SESSION['panier_appro'] = [];
        }

        if (isset($_SESSION['panier_appro'][$articleId])) {
            $_SESSION['panier_appro'][$articleId]['qte'] += $qte;
        } else {
            $_SESSION['panier_appro'][$articleId] = [
                'article_id' => $article['id'],
                'libelle' => $article['libelle'],
                'prixAchat' => $article['prixachat'],
                'qte' => $qte
            ];
        }
    }

    header("Location: /");
    exit;
}

function retirerArticlePanier(): void {

    $articleId = (int) ($_POST['article_id'] ?? 0);

    if (isset($_SESSION['panier_appro'][$articleId])) {
        unset($_SESSION['panier_appro'][$articleId]);
    }

    header("Location: /");
    exit;
}

function enregistrerApprovisionnement(): void {

    $panier = $_SESSION['panier_appro'] ?? [];

    if (empty($panier)) {
        header("Location: /");
        exit;
    }

    $fournisseurId = (int) ($_POST['fournisseur_id'] ?? 0);
    $refBL = $_POST['ref_bl'] ?? '';

    creerApprovisionnement($fournisseurId, $refBL, $panier);

    unset($_SESSION['panier_appro']);

    header("Location: /");
    exit;
}

function confirmerReceptionBordereau(): void {

    $approvisionnementId = (int) ($_POST['approvisionnement_id'] ?? 0);
    $qteRecues = $_POST['qte_recue'] ?? [];
    $prixAchats = $_POST['prix_achat_reel'] ?? [];
    $articleIds = $_POST['article_id'] ?? [];

    $lignes = [];

    foreach ($qteRecues as $ligneId => $qte) {
        $lignes[$ligneId] = [
            'qte_recue' => (int) $qte,
            'prix_achat_reel' => (float) $prixAchats[$ligneId],
            'article_id' => (int) $articleIds[$ligneId]
        ];
    }

    confirmerReception($approvisionnementId, $lignes);

    header("Location: /");
    exit;
}
