<?php
require_once __DIR__."/database.php";

require_once __DIR__."/controller.php";

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

switch ($uri) {
    case '/':
        listerCommande();
        break;

    case '/fournisseur/creer':
        creerFournisseur();
        break;

    case '/approvisionnement/ajouter-article':
        ajouterArticlePanier();
        break;

    case '/approvisionnement/retirer-article':
        retirerArticlePanier();
        break;

    case '/approvisionnement/enregistrer':
        enregistrerApprovisionnement();
        break;

    case '/approvisionnement/receptionner':
        confirmerReceptionBordereau();
        break;

    default:
        break;
}