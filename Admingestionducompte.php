<?php
require_once 'db.php';
session_start();

// Vérification si l'utilisateur est un administrateur (vous devrez implémenter votre propre logique d'admin)
$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

if (!$isAdmin) {
    // Rediriger ou afficher un message d'erreur si l'utilisateur n'est pas admin
    header("Location: unauthorized.php");
    exit();
}

// Logique pour récupérer les données nécessaires pour le tableau de bord (ventes, livraisons, etc.)
// Exemple (à adapter à votre structure de base de données) :
try {
    $nombreProduits = $pdo->query("SELECT COUNT(*) FROM produits")->fetchColumn();
    $stockTotal = $pdo->query("SELECT SUM(quantite_stock) FROM produits")->fetchColumn();
    $commandesEnAttente = $pdo->query("SELECT COUNT(*) FROM commandes WHERE etat = 'en attente'")->fetchColumn();
    $livraisonsEnCours = $pdo->query("SELECT COUNT(*) FROM livraisons WHERE etat = 'en cours'")->fetchColumn();
    $ventesAujourdhui = $pdo->query("SELECT SUM(montant) FROM commandes WHERE DATE(date_commande) = CURDATE() AND etat = 'validée'")->fetchColumn() ?: 0;
    $utilisateursTotal = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
    // ... autres requêtes pour l'historique, etc.
} catch (PDOException $e) {
    echo "Erreur lors de la récupération des données du tableau de bord : " . $e->getMessage();
    // Gérer l'erreur de manière appropriée
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de Bord Administrateur</title>
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f4;
            color: #333;
        }

        .container {
            width: 90%;
            margin: 20px auto;
            background-color: #fff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        h1 {
            color: #0056b3;
            text-align: center;
            margin-bottom: 20px;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .dashboard-item {
            background-color: #e9ecef;
            padding: 20px;
            border-radius: 6px;
            border-left: 5px solid #007bff;
        }

        .dashboard-item h2 {
            margin-top: 0;
            color: #333;
        }

        .dashboard-item p {
            color: #6c757d;
            margin-bottom: 0;
        }

        .dashboard-item a {
            display: block;
            margin-top: 10px;
            color: #007bff;
            text-decoration: none;
        }

        .dashboard-item a:hover {
            text-decoration: underline;
        }

        /* Style pour la navigation */
        nav {
            background-color: #0056b3;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        nav ul {
            list-style-type: none;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: flex-start;
        }

        nav ul li {
            margin: 0 15px;
        }

        nav ul li a {
            text-decoration: none;
            color: white;
            font-size: 16px;
        }

        nav ul li a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Tableau de Bord Administrateur</h1>

    <nav>
        <ul>
            <li><a href="admin_produits.php"><ion-icon name="cube-outline"></ion-icon> Gestion des Produits</a></li>
            <li><a href="admin_stock.php"><ion-icon name="layers-outline"></ion-icon> Gestion du Stock</a></li>
            <li><a href="admin_reception.php"><ion-icon name="arrow-down-circle-outline"></ion-icon> Réception Fournisseur</a></li>
            <li><a href="admin_commandes.php"><ion-icon name="cart-outline"></ion-icon> Gestion des Commandes</a></li>
            <li><a href="admin_livraisons.php"><ion-icon name="bicycle-outline"></ion-icon> Créer une Livraison</a></li>
            <li><a href="admin_societe_livraison.php"><ion-icon name="bus-outline"></ion-icon> Choisir Société Livraison</a></li>
            <li><a href="admin_etat_livraison.php"><ion-icon name="flag-outline"></ion-icon> Changer État Livraison</a></li>
            <li><a href="admin_ventes.php"><ion-icon name="stats-chart-outline"></ion-icon> Consultation des Ventes</a></li>
            <li><a href="admin_historique.php"><ion-icon name="time-outline"></ion-icon> Historique</a></li>
            <li><a href="admin_utilisateurs.php"><ion-icon name="people-outline"></ion-icon> Gestion des Utilisateurs</a></li>
            <li><a href="logout.php"><ion-icon name="log-out-outline"></ion-icon> Déconnexion</a></li>
        </ul>
    </nav>

    <div class="dashboard-grid">
        <div class="dashboard-item">
            <h2><ion-icon name="cube-outline"></ion-icon> Produits</h2>
            <p>Nombre total de produits : <?= $nombreProduits ?? 'N/A' ?></p>
            <a href="admin_produits.php">Ajouter / Modifier / Supprimer</a>
        </div>

        <div class="dashboard-item">
            <h2><ion-icon name="layers-outline"></ion-icon> Stock</h2>
            <p>Stock total : <?= $stockTotal ?? 'N/A' ?> unités</p>
            <a href="admin_stock.php">Gérer le stock</a>
        </div>

        <div class="dashboard-item">
            <h2><ion-icon name="arrow-down-circle-outline"></ion-icon> Réception Fournisseur</h2>
            <p>Gérer l'arrivée des produits.</p>
            <a href="admin_reception.php">Recevoir les produits</a>
        </div>

        <div class="dashboard-item">
            <h2><ion-icon name="cart-outline"></ion-icon> Commandes</h2>
            <p>Commandes en attente : <?= $commandesEnAttente ?? 'N/A' ?></p>
            <a href="admin_commandes.php">Valider les commandes</a>
        </div>

        <div class="dashboard-item">
            <h2><ion-icon name="bicycle-outline"></ion-icon> Livraisons</h2>
            <p>Livraisons en cours : <?= $livraisonsEnCours ?? 'N/A' ?></p>
            <a href="admin_livraisons.php">Créer une livraison</a>
        </div>

        <div class="dashboard-item">
            <h2><ion-icon name="bus-outline"></ion-icon> Société de Livraison</h2>
            <p>Gérer les partenaires de livraison.</p>
            <a href="admin_societe_livraison.php">Choisir une société</a>
        </div>

        <div class="dashboard-item">
            <h2><ion-icon name="flag-outline"></ion-icon> État des Livraisons</h2>
            <p>Suivre l'état des expéditions.</p>
            <a href="admin_etat_livraison.php">Changer l'état</a>
        </div>

        <div class="dashboard-item">
            <h2><ion-icon name="stats-chart-outline"></ion-icon> Ventes</h2>
            <p>Ventes aujourd'hui : <?= $ventesAujourdhui ?> DH</p>
            <a href="admin_ventes.php">Consulter les ventes</a>
        </div>

        <div class="dashboard-item">
            <h2><ion-icon name="time-outline"></ion-icon> Historique</h2>
            <p>Consulter l'historique des actions.</p>
            <a href="admin_historique.php">Voir l'historique</a>
        </div>

        <div class="dashboard-item">
            <h2><ion-icon name="people-outline"></ion-icon> Utilisateurs</h2>
            <p>Nombre total d'utilisateurs : <?= $utilisateursTotal ?? 'N/A' ?></p>
            <a href="admin_utilisateurs.php">Gérer les utilisateurs</a>
        </div>
    </div>
</div>
</body>
</html>