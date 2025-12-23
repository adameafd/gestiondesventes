<?php
session_start();
require_once 'db.php';
if (empty($_SESSION['panier'])) {
    header("Location: panier.php");
    exit();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $total = 0;
    foreach ($_SESSION['panier'] as $product_id => $qte) {
        $stmt = $pdo->prepare("SELECT prix FROM produits WHERE id = ?");
        $stmt->execute([$product_id]);
        $produit = $stmt->fetch();
        if ($produit) {
            $total += $produit['prix'] * $qte;
        }
    }
    $stmt = $pdo->prepare("INSERT INTO commandes (statut, total) VALUES ('En attente', ?)");
    $stmt->execute([$total]);
    $commande_id = $pdo->lastInsertId();
    $insert = $pdo->prepare("INSERT INTO commande_produits (commande_id, produit_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)");
    foreach ($_SESSION['panier'] as $product_id => $qte) {
        $stmt = $pdo->prepare("SELECT prix FROM produits WHERE id = ?");
        $stmt->execute([$product_id]);
        $produit = $stmt->fetch();

        if ($produit) {
            $prix_unitaire = $produit['prix'];
            $insert->execute([$commande_id, $product_id, $qte, $prix_unitaire]);
        }
    }
    $_SESSION['panier'] = [];
    header("Location: confirmation.php?commande=$commande_id");
    exit();
}
$ids = array_keys($_SESSION['panier']);
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$stmt = $pdo->prepare("SELECT * FROM produits WHERE id IN ($placeholders)");
$stmt->execute($ids);
$produits = $stmt->fetchAll();
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Client</title>
    <link rel="stylesheet" href="style.css">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <style>
        .btn {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 50px;
            text-align: center;
            font-size: 16px;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
            color: white;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            background: linear-gradient(145deg, #2a2185, #2a2185); /* Dégradé vert */
        }

        .btn:hover {
            transform: scale(1.05); /* Zoom au survol */
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2); /* Ombre plus marquée */
            background: linear-gradient(145deg, #3c7d47, #2a6e3f); /* Couleur plus foncée au survol */
        }

        .btn:active {
            transform: scale(1.02); /* Petit effet lors du clic */
            background: linear-gradient(145deg, #3c7d47, #2a6e3f);
        }

        .btn-secondary {
            background: linear-gradient(145deg, #777, #555); /* Dégradé gris pour le bouton secondaire */
            color: white;
        }

        .btn-secondary:hover {
            background: linear-gradient(145deg, #666, #444);
            transform: scale(1.05);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.2);
        }

        .btn-secondary:active {
            background: linear-gradient(145deg, #555, #333);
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
            <li><a href="client_dashboard.php"><span class="icon"><ion-icon name="home-outline"></ion-icon></span><span class="title">Dashboard</span></a></li>
            <li><a href="catalogue.php"><span class="icon"><ion-icon name="book-outline"></ion-icon></span><span class="title">Catalogue</span></a></li>
            <li><a href="panier.php"><span class="icon"><ion-icon name="cart-outline"></ion-icon></span><span class="title">Panier</span></a></li>
            <li><a href="suivi.php"><span class="icon"><ion-icon name="cube-outline"></ion-icon></span><span class="title">Suivi de la commande</span></a></li>
            <li><a href="login.html"><span class="icon"><ion-icon name="log-out-outline"></ion-icon></span><span class="title">Sign Out</span></a></li>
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
                    <h2>🧾 Récapitulatif de votre commande</h2>
                </div>
                <table border="1" cellpadding="10" cellspacing="0">
                    <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Quantité</th>
                        <th>Prix Unitaire</th>
                        <th>Sous-total</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $total = 0;
                    foreach ($produits as $produit):
                        $qte = $_SESSION['panier'][$produit['id']];
                        $sous_total = $produit['prix'] * $qte;
                        $total += $sous_total;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($produit['nom']) ?></td>
                            <td><?= $qte ?></td>
                            <td><?= number_format($produit['prix'], 2, ',', ' ') ?> €</td>
                            <td><?= number_format($sous_total, 2, ',', ' ') ?> €</td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="3" style="text-align: right;"><strong>Total :</strong></td>
                        <td><strong><?= number_format($total, 2, ',', ' ') ?> €</strong></td>
                    </tr>
                    </tbody>
                </table>

                <form method="POST" style="margin-top: 20px;">
                    <button type="submit" class="btn">✅ Confirmer la commande</button>
                    <a href="panier.php" class="btn btn-secondary">⬅ Retour au panier</a>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    let list = document.querySelectorAll(".navigation li");
    function activeLink() {
        list.forEach((item) => item.classList.remove("hovered"));
        this.classList.add("hovered");
    }
    list.forEach((item) => item.addEventListener("mouseover", activeLink));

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
