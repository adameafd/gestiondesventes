<?php
require_once 'db.php';

$notifications = [];

// 1. Produits en rupture ou presque (quantité ≤ 3)
$produits = $pdo->query("SELECT nom FROM produits WHERE quantite_stock = 0")->fetchAll(PDO::FETCH_COLUMN);
foreach ($produits as $produit) {
    $notifications[] = "Alerte : '$produit' est  en rupture !";
}



// 2. Commandes récentes (dernières 15 minutes)
$commandes = $pdo->query("
    SELECT id FROM commandes
    WHERE date_commande >= NOW() - INTERVAL 15 MINUTE
")->fetchAll(PDO::FETCH_COLUMN);
foreach ($commandes as $id) {
    $notifications[] = "Nouvelle commande reçue : #$id";
}

// 3. Nouveaux clients (dernières 15 minutes)
$clients = $pdo->query("
    SELECT nom FROM clients
    WHERE created_at >= NOW() - INTERVAL 15 MINUTE
")->fetchAll(PDO::FETCH_COLUMN);
foreach ($clients as $nom) {
    $notifications[] = "Nouveau client inscrit : $nom";
}

// 4. Nouveaux fournisseurs inscrits (dernières 15 minutes)
$fournisseurs = $pdo->query("
    SELECT nom FROM fournisseurs
    WHERE created_at >= NOW() - INTERVAL 15 MINUTE
")->fetchAll(PDO::FETCH_COLUMN);
foreach ($fournisseurs as $nom_fournisseur) {
    $notifications[] = "Nouveau fournisseur inscrit : $nom_fournisseur";
}

// 5. Nouveaux vendeurs inscrits (dernières 15 minutes)
$vendeurs = $pdo->query("
    SELECT nom FROM vendeurs
    WHERE created_at >= NOW() - INTERVAL 15 MINUTE
")->fetchAll(PDO::FETCH_COLUMN);
foreach ($vendeurs as $nom_vendeur) {
    $notifications[] = "Nouveau vendeur inscrit : $nom_vendeur";
}

// 6. Nouvelles ventes (dernières 15 minutes)
$ventes = $pdo->query("
    SELECT id FROM ventes
    WHERE date_vente >= NOW() - INTERVAL 15 MINUTE
")->fetchAll(PDO::FETCH_COLUMN);
foreach ($ventes as $id_vente) {
    $notifications[] = "Nouvelle vente effectuée : #$id_vente";
}

// Renvoie tout en JSON
echo json_encode($notifications);
?>
