<?php
session_start();
require_once 'db.php';


$commandes = $pdo->query("SELECT * FROM commandes ORDER BY id DESC")->fetchAll();

$societesAssociees = [];
$stmt = $pdo->query("SELECT * FROM societes_livraison");
while ($row = $stmt->fetch()) {
    $societesAssociees[$row['id']] = $row['nom'];
}


$commande_details = [];
foreach ($commandes as $commande) {
    $stmt = $pdo->prepare("
        SELECT cp.*, p.nom, p.prix 
        FROM commande_produits cp 
        JOIN produits p ON cp.produit_id = p.id 
        WHERE cp.commande_id = ?
    ");
    $stmt->execute([$commande['id']]);
    $commande_details[$commande['id']] = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Suivi des Commandes</title>
    <link rel="stylesheet" href="style8.css">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <style>
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        th, td {
            text-align: center;
            vertical-align: middle;
            padding: 10px;
        }

        th {
            background-color: #f2f2f2;
        }

        tr {
            border-bottom: 1px solid #ccc;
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
            <div class="search"><label><input type="text" placeholder="Recherche..."><ion-icon name="search-outline"></ion-icon></label></div>
            <div class="user"><img src="imge/customer01.jpg" alt="Client"></div>
        </div>

        <div class="cardBox">
            <div class="card"><div><div class="numbers">Téléphone</div></div><div class="iconBx"><ion-icon name="phone-portrait-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Ordinateur</div></div><div class="iconBx"><ion-icon name="laptop-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Télévision</div></div><div class="iconBx"><ion-icon name="tv-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Autre</div></div><div class="iconBx"><ion-icon name="ellipsis-horizontal-outline"></ion-icon></div></div>
        </div>

        <div class="details" style="width: 90%; max-width: 1200px; margin: 0 auto;">
            <div class="recentOrders" style="width: 100%;">
                <div class="cardHeader">
                    <h2>📦 Historique des commandes</h2>
                </div>

                <?php if (count($commandes) === 0): ?>
                    <p>Vous n’avez encore passé aucune commande.</p>
                <?php else: ?>
                    <?php foreach ($commandes as $commande): ?>
                        <?php
                        $badgeColor = match ($commande['statut']) {
                            'En attente' => '#FFA000',
                            'En cours' => '#42A5F5',
                            'Livrée' => '#43A047',
                            default => '#9E9E9E',
                        };
                        ?>

                        <div style="margin-bottom: 30px; border-bottom: 1px solid #ccc; padding-bottom: 15px;">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <h3>Commande #<?= $commande['id'] ?></h3>
                                <span style="background: <?= $badgeColor ?>; color: white; padding: 5px 12px; border-radius: 12px; font-size: 0.8em;">
                            <?= htmlspecialchars($commande['statut']) ?>
                        </span>
                            </div>
                            <table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
                                <thead>
                                <tr style="background-color: #f2f2f2;">
                                    <th>Produit</th>
                                    <th>Quantité</th>
                                    <th>Prix unitaire</th>
                                    <th>Sous-total</th>
                                    <th>Date de livraison</th>
                                    <th>Société de livraison</th>
                                    <th>Action</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php
                                $total = 0;
                                foreach ($commande_details[$commande['id']] as $produit):
                                    $sous_total = $produit['prix'] * $produit['quantite'];
                                    $total += $sous_total;
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($produit['nom']) ?></td>
                                        <td><?= $produit['quantite'] ?></td>
                                        <td><?= number_format($produit['prix'], 2, ',', ' ') ?> €</td>
                                        <td><?= number_format($sous_total, 2, ',', ' ') ?> €</td>
                                        <td><?= $commande['date_livraison'] ? htmlspecialchars($commande['date_livraison']) : 'Non définie' ?></td>
                                        <td><?= isset($societesAssociees[$commande['societe_livraison_id']]) ? htmlspecialchars($societesAssociees[$commande['societe_livraison_id']]) : 'Non définie' ?></td>
                                        <td>

                                            <form action="supprimer_commande.php" method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette commande ?');">
                                                <input type="hidden" name="commande_id" value="<?= $commande['id'] ?>">
                                                <button type="submit" style="background-color: #f44336; color: white; padding: 5px 15px; border: none; cursor: pointer;">Supprimer</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>

                            <p style="margin-top: 10px;"><strong>Total : <?= number_format($total, 2, ',', ' ') ?> €</strong></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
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
