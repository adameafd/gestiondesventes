<?php
session_start();
require_once 'db.php';

// Vérification que l'utilisateur est un admin

// Suppression d'une commande
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM commande_produits WHERE commande_id = ?");
    $stmt->execute([$_POST['delete_id']]);

    $stmt = $pdo->prepare("DELETE FROM commandes WHERE id = ?");
    $stmt->execute([$_POST['delete_id']]);

    header("Location: admin_commandes.php");
    exit();
}

// Mise à jour du statut
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['commande_id'], $_POST['statut'], $_POST['societe_livraison'])) {
    $dateLivraison = !empty($_POST['date_livraison']) ? $_POST['date_livraison'] : null;
    $societeLivraison = $_POST['societe_livraison'];

    $stmt = $pdo->prepare("UPDATE commandes SET statut = ?, date_livraison = ?, societe_livraison_id = ? WHERE id = ?");
    $stmt->execute([$_POST['statut'], $dateLivraison, $societeLivraison, $_POST['commande_id']]);
    header("Location: admin_commandes.php");
    exit();
}

// Récupérer la liste des sociétés de livraison
$societes = $pdo->query("SELECT * FROM societes_livraison")->fetchAll();

$commandes = $pdo->query("SELECT * FROM commandes ORDER BY id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Commandes - Admin</title>
    <link rel="stylesheet" href="style2.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <style>
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s ease;
        }
        .btn-update {
            background-color: #2980b9;
            color: white;
        }
        .btn-update:hover {
            background-color: #21618c;
        }
        .btn-delete {
            background-color: #e74c3c;
            color: white;
        }
        .btn-delete:hover {
            background-color: #c0392b;
        }
        .status.enattente {
            background-color: #f39c12;
            color: white;
            padding: 4px 8px;
            border-radius: 5px;
            font-weight: bold;
        }
        .status.encours {
            background-color: #3498db;
            color: white;
            padding: 4px 8px;
            border-radius: 5px;
            font-weight: bold;
        }
        .status.livrée {
            background-color: #2ecc71;
            color: white;
            padding: 4px 8px;
            border-radius: 5px;
            font-weight: bold;
        }
        select {
            padding: 5px;
            border-radius: 4px;
        }
        table td, table th {
            vertical-align: middle;
            text-align: center;
        }
        .produits {
            font-size: 13px;
            text-align: left;
            padding: 5px 10px;
        }
        .produits ul {
            margin: 5px 0;
            padding-left: 20px;
        }
        .details {
            margin-top: 20px;
        }
        .notification {
            position: relative;
            margin-right: 20px;
            cursor: pointer;
        }

        .notification .icon {
            font-size: 22px;
            color: #333;
            position: relative;
        }

        .notification .badge {
            position: absolute;
            top: -8px;
            right: -10px;
            background: red;
            color: white;
            font-size: 12px;
            padding: 2px 6px;
            border-radius: 50%;
        }

        .notification .dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 35px;
            background: white;
            width: 220px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            border-radius: 6px;
            z-index: 100;
        }

        .notification .dropdown p {
            padding: 10px;
            margin: 0;
            border-bottom: 1px solid #eee;
            font-size: 14px;
            color: #333;
        }

        .notification .dropdown p:last-child {
            border-bottom: none;
        }
        @keyframes pulse {
            0%   { transform: scale(1); }
            50%  { transform: scale(1.3); }
            100% { transform: scale(1); }
        }
        .pulse {
            animation: pulse 0.3s ease;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="navigation">
        <ul>
            <li>
                <a href="#"><span class="icon"><ion-icon name="logo-apple"></ion-icon></span><span class="title">Telephoni</span></a>
            </li>
            <li><a href="admin_dashboard.php"><span class="icon"><i class="fas fa-home"></i></span><span class="title">Dashboard</span></a></li>
            <li><a href="admin_produits.php"><span class="icon"><i class="fas fa-box"></i></span><span class="title">Produits</span></a></li>
            <li><a href="admin_categories.php"><span class="icon"><i class="fas fa-tags"></i></span><span class="title">Catégories</span></a></li>
            <li><a href="admin_commandes.php" class="hovered"><span class="icon"><i class="fas fa-shopping-cart"></i></span><span class="title">Commandes</span></a></li>
            <li><a href="admin_utilisateurs.php"><span class="icon"><i class="fas fa-users"></i></span><span class="title">Gestion des Comptes</span></a></li>
            <li><a href="login.html"><span class="icon"><ion-icon name="log-out-outline"></ion-icon></span><span class="title">Déconnexion</span></a></li>
        </ul>
    </div>

    <div class="main">
        <div class="topbar">
            <div class="toggle"><ion-icon name="menu-outline"></ion-icon></div>
            <div class="search"><label><input type="text" placeholder="Search here"><ion-icon name="search-outline"></ion-icon></label></div>


            <div class="user"><img src="imge/customer01.jpg" alt=""></div>
        </div>
        <div class="cardBox">
            <div class="card"><div><div class="numbers">Telephone</div></div><div class="iconBx"><ion-icon name="phone-portrait-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Ordinateur</div></div><div class="iconBx"><ion-icon name="laptop-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Television</div></div><div class="iconBx"><ion-icon name="tv-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Autre</div></div><div class="iconBx"><ion-icon name="ellipsis-horizontal-outline"></ion-icon></div></div>
        </div>
        <div class="details">
            <div class="recentOrders">
                <div class="cardHeader">
                    <h2>Gestion des Commandes</h2>
                </div>
                <table border="1" width="100%">
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Produit</th>
                        <th>Quantité</th>
                        <th>Date</th>
                        <th>Statut</th>
                        <th>Prix</th>
                        <th>Date Livraison</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($commandes as $commande): ?>
                        <?php
                        $details = $pdo->prepare("SELECT p.nom, cp.quantite FROM commande_produits cp JOIN produits p ON cp.produit_id = p.id WHERE cp.commande_id = ?");
                        $details->execute([$commande['id']]);
                        $produits = $details->fetchAll();
                        $first = true;
                        foreach ($produits as $produit):
                            ?>
                            <tr>
                                <td><?= $first ? $commande['id'] : '' ?></td>
                                <td><?= htmlspecialchars($produit['nom']) ?></td>
                                <td><?= $produit['quantite'] ?></td>
                                <td><?= $first ? htmlspecialchars($commande['date_commande']) : '' ?></td>
                                <td><?= $first ? '<span class="status ' . strtolower(str_replace(' ', '', $commande['statut'])) . '">' . htmlspecialchars($commande['statut']) . '</span>' : '' ?></td>
                                <td><?= $first ? number_format($commande['total'], 2, ',', ' ') . ' €' : '' ?></td>
                                <td><?= $first ? ($commande['date_livraison'] ? htmlspecialchars($commande['date_livraison']) : 'Non définie') : '' ?></td>
                                <td>
                                    <?php if ($first): ?>
                                        <form method="POST" style="display:inline-block; margin-right: 8px;">
                                            <input type="hidden" name="commande_id" value="<?= $commande['id'] ?>">
                                            <select name="statut">
                                                <option value="En attente" <?= $commande['statut'] === 'En attente' ? 'selected' : '' ?>>En attente</option>
                                                <option value="En cours" <?= $commande['statut'] === 'En cours' ? 'selected' : '' ?>>En cours</option>
                                                <option value="Livrée" <?= $commande['statut'] === 'Livrée' ? 'selected' : '' ?>>Livrée</option>
                                            </select>
                                            <input type="date" name="date_livraison" value="<?= $commande['date_livraison'] ? date('Y-m-d', strtotime($commande['date_livraison'])) : '' ?>" style="margin-left: 5px;">
                                            <select name="societe_livraison" style="margin-left: 5px;">
                                                <option value="">Choisir une société de livraison</option>
                                                <?php foreach ($societes as $societe): ?>
                                                    <option value="<?= $societe['id'] ?>" <?= $commande['societe_livraison_id'] == $societe['id'] ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($societe['nom']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-update" title="Mettre à jour"><i class="fas fa-sync-alt"></i></button>
                                        </form>
                                        <!-- Formulaire de suppression -->
                                        <form method="POST" style="display:inline-block;">
                                            <input type="hidden" name="delete_id" value="<?= $commande['id'] ?>">
                                            <button type="submit" class="btn btn-delete" title="Supprimer"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php $first = false; endforeach; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    let list = document.querySelectorAll(".navigation li");
    list.forEach((item) => item.addEventListener("mouseover", function () {
        list.forEach((el) => el.classList.remove("hovered"));
        this.classList.add("hovered");
    }));
    let toggle = document.querySelector(".toggle");
    let navigation = document.querySelector(".navigation");
    let main = document.querySelector(".main");
    toggle.onclick = () => {
        navigation.classList.toggle("active");
        main.classList.toggle("active");
    };
</script>
</body>
</html>
