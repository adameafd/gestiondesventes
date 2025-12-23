<?php
session_start();
require_once 'db.php';

// Suppression d'un produit
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $pdo->prepare("DELETE FROM produits WHERE id = ?")->execute([$id]);
    header("Location: admin_produits.php");
    exit();
}

// Mise à jour du prix
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['prix'])) {
    $id = (int) $_POST['id'];
    $prix = (float) $_POST['prix'];
    $pdo->prepare("UPDATE produits SET prix = ? WHERE id = ?")->execute([$prix, $id]);
    header("Location: admin_produits.php");
    exit();
}

// Validation ou Invalidation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['valider_id'])) {
        $id = (int) $_POST['valider_id'];
        $pdo->prepare("UPDATE produits SET valide = 1 WHERE id = ?")->execute([$id]);
    }
    if (isset($_POST['invalider_id'])) {
        $id = (int) $_POST['invalider_id'];
        $pdo->prepare("UPDATE produits SET valide = 0 WHERE id = ?")->execute([$id]);
    }
    header("Location: admin_produits.php");
    exit();
}

$produits = $pdo->query("SELECT * FROM produits ORDER BY categorie, id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Produits - Admin</title>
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
            color: white;
        }
        .btn-modifier { background-color: #2980b9; }
        .btn-modifier:hover { background-color: #21618c; }

        .btn-supprimer { background-color: #e74c3c; }
        .btn-supprimer:hover { background-color: #c0392b; }

        .btn-valider { background-color: #27ae60; }
        .btn-valider:hover { background-color: #1e8449; }

        .btn-invalider { background-color: #f39c12; }
        .btn-invalider:hover { background-color: #d68910; }

        table {
            width: 100%;
            border-collapse: collapse;
        }
        table thead {
            background-color: var(--blue);
            color: white;
        }
        table th, table td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #ccc;
        }
        table tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        table tbody tr:hover {
            background-color: #eef5ff;
        }
        .cardHeader {
            display: flex;
            justify-content: center;
            margin: 20px 0;
        }
        .cardHeader h2 {
            text-align: center;
            color: var(--blue);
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
            <li><a href="#"><span class="icon"><ion-icon name="logo-apple"></ion-icon></span><span class="title">Telephoni</span></a></li>
            <li><a href="admin_dashboard.php"><span class="icon"><i class="fas fa-home"></i></span><span class="title">Dashboard</span></a></li>
            <li><a href="admin_produits.php"><span class="icon"><i class="fas fa-box"></i></span><span class="title">Produits</span></a></li>
            <li><a href="admin_categories.php"><span class="icon"><i class="fas fa-tags"></i></span><span class="title">Catégories</span></a></li>
            <li><a href="admin_commandes.php"><span class="icon"><i class="fas fa-shopping-cart"></i></span><span class="title">Commandes</span></a></li>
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

        <div class="details">
            <div class="recentOrders">
                <div class="cardHeader"><h2>📂Gestion des Produits📂</h2></div>
                <table>
                    <thead>

                    </thead>
                    <tbody>
                    <?php
                    $categories = [];
                    foreach ($produits as $produit) {
                        $categories[$produit['categorie']][] = $produit;
                    }

                    foreach ($categories as $categorie => $produitsDeCategorie):
                        ?>
                        <!-- Ligne de catégorie -->
                        <tr style="background-color: #3c8dbc; color: white;">
                            <td colspan="7" style="font-size: 18px; font-weight: bold; text-align: left; text-align: center; padding: 10px;">
                                📂 <?= htmlspecialchars($categorie) ?>
                            </td>
                        </tr>

                        <!-- En-têtes des colonnes pour chaque groupe -->
                        <tr style="background-color: var(--blue); color: white;">
                            <th>Nom</th>
                            <th>Catégorie</th>
                            <th>Prix Proposé</th>
                            <th>Prix Final</th>
                            <th>Stock</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>

                        <?php foreach ($produitsDeCategorie as $produit): ?>
                        <tr>
                            <td><?= htmlspecialchars($produit['nom']) ?></td>
                            <td><?= htmlspecialchars($produit['categorie']) ?></td>
                            <td><?= number_format($produit['prix_propose'], 2, ',', ' ') ?> €</td>
                            <td>
                                <form method="POST" style="display:flex; gap: 5px; justify-content: center;">
                                    <input type="hidden" name="id" value="<?= $produit['id'] ?>">
                                    <input type="number" name="prix" value="<?= $produit['prix'] ?>" step="0.01" style="padding: 4px; border-radius: 4px; width: 80px;">
                                    <button type="submit" class="btn btn-modifier"><i class="fas fa-edit"></i></button>
                                </form>
                            </td>
                            <td><?= $produit['quantite_stock'] ?></td>
                            <td>
                                <?php if ($produit['valide']): ?>
                                    <span style="color: green; font-weight: bold;">Validé</span>
                                <?php else: ?>
                                    <span style="color: red; font-weight: bold;">En attente</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$produit['valide']): ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="valider_id" value="<?= $produit['id'] ?>">
                                        <button type="submit" class="btn btn-valider">Valider</button>
                                    </form>
                                <?php else: ?>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="invalider_id" value="<?= $produit['id'] ?>">
                                        <button type="submit" class="btn btn-invalider">Invalider</button>
                                    </form>
                                <?php endif; ?>
                                <a href="?delete=<?= $produit['id'] ?>" class="btn btn-supprimer" onclick="return confirm('Supprimer ce produit ?')">
                                    <i class="fas fa-trash-alt"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
    let list = document.querySelectorAll(".navigation li");
    list.forEach(item => item.addEventListener("mouseover", function () {
        list.forEach(el => el.classList.remove("hovered"));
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
