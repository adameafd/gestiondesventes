<?php
require_once 'db.php';

// ✅ Démarrage sécurisé de la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Vérifier si l'utilisateur est un vendeur
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'vendeur') {
    header("Location: login.html");
    exit();
}

// ✅ Vérifier et récupérer l'ID du vendeur
if (!isset($_SESSION['user']['id'])) {
    die("Erreur : ID du vendeur non trouvé dans la session. Veuillez vous reconnecter.");
}
$vendeur_id = $_SESSION['user']['id'];

// 🔄 Récupérer les clients
$clients = $pdo->query("SELECT id, nom, email FROM clients")->fetchAll();

// ✅ Gestion de déclaration d'une vente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['declare_sale'])) {
    $produit_id = (int)$_POST['produit_id'];
    $quantite = (int)$_POST['quantite'];
    $client_id = (int)$_POST['client_id'];

    $stmt = $pdo->prepare("SELECT id, prix, quantite_stock FROM produits WHERE id = ? AND valide = 1");
    $stmt->execute([$produit_id]);
    $produit = $stmt->fetch();

    if ($produit && $produit['quantite_stock'] >= $quantite) {
        $total = $produit['prix'] * $quantite;

        $stmt = $pdo->prepare("INSERT INTO ventes (vendeur_id, client_id, total) VALUES (?, ?, ?)");
        $stmt->execute([$vendeur_id, $client_id, $total]);

        $vente_id = $pdo->lastInsertId();

        $stmt = $pdo->prepare("INSERT INTO vente_details (vente_id, produit_id, quantite, prix_unitaire) VALUES (?, ?, ?, ?)");
        $stmt->execute([$vente_id, $produit_id, $quantite, $produit['prix']]);


        $stmt = $pdo->prepare("UPDATE produits SET quantite_stock = quantite_stock - ? WHERE id = ?");
        $stmt->execute([$quantite, $produit_id]);

        $successMessage = "Vente déclarée avec succès !";
    } else {
        $errorMessage = "Stock insuffisant ou produit inexistant.";
    }
}

// 🔄 Récupérer les produits disponibles et validés
$produits = $pdo->query("SELECT * FROM produits WHERE quantite_stock > 0 AND valide = 1")->fetchAll();

// 🔄 Récupérer les ventes récentes
$ventes = $pdo->query("
    SELECT v.id, v.total, c.nom AS client_nom, v.date_vente, vd.quantite
    FROM ventes v
    JOIN clients c ON v.client_id = c.id
    JOIN vente_details vd ON v.id = vd.vente_id
    WHERE v.vendeur_id = $vendeur_id
    ORDER BY v.date_vente DESC 
    LIMIT 5
")->fetchAll();

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Vendeur</title>
    <link rel="stylesheet" href="style.css">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <style>
        /* Style personnalisé pour le tableau des produits */
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        table th, table td {
            padding: 10px;
            border: 1px solid #ccc;
        }
        table th {
            background-color: #f4f4f4;
            text-align: left;
        }
        table tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        table tr:hover {
            background-color: #eaeaea;
        }
        .vente-form-wrapper {
            margin-top: 20px;
        }
        .vente-form-wrapper select,
        .vente-form-wrapper input[type="number"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }
        .vente-form-wrapper button {
            background-color: #007bff;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .vente-form-wrapper button:hover {
            background-color: #0056b3;
        }

        /* Ajout du style pour aligner le formulaire et le tableau côte à côte */
        .cardBox {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
        }
        .vente-form-wrapper {
            width: 48%; /* Formulaire occupe 48% de l'espace */
            margin-right: 2%;
        }
        .recentOrders {
            width: 48%; /* Tableau occupe 48% de l'espace */
            overflow: auto;
        }
    </style>
</head>
<body>
<div class="container">
    <!-- ========== Navigation ========== -->
    <div class="navigation">
        <ul>
            <li>
                <a href="#"><span class="icon"><ion-icon name="logo-apple"></ion-icon></span><span class="title">Telephoni</span></a>
            </li>
            <li><a href="vendeur_dashboard.php"><span class="icon"><ion-icon name="home-outline"></ion-icon></span><span class="title">Dashboard</span></a></li>
            <li><a href="gestion_ventes.php"><span class="icon"><ion-icon name="cash-outline"></ion-icon></span><span class="title">Gestion des ventes</span></a></li>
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
            <div class="card"><div><div class="numbers">Téléphone</div></div><div class="iconBx"><ion-icon name="phone-portrait-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Ordinateur</div></div><div class="iconBx"><ion-icon name="laptop-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Télévision</div></div><div class="iconBx"><ion-icon name="tv-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Autre</div></div><div class="iconBx"><ion-icon name="ellipsis-horizontal-outline"></ion-icon></div></div>
        </div>

        <!-- ========== Section Déclaration de Vente et Ventes Récentes côte à côte ========== -->
        <div class="cardBox">
            <div class="vente-form-wrapper">
                <div class="card">
                    <div>
                        <div class="numbers">Déclarer une vente</div>
                        <?php if (isset($successMessage)): ?>
                            <div class="success"><?= $successMessage ?></div>
                        <?php endif; ?>
                        <?php if (isset($errorMessage)): ?>
                            <div class="error"><?= $errorMessage ?></div>
                        <?php endif; ?>
                        <form method="POST" action="">
                            <select name="produit_id" required>
                                <option value="">Sélectionnez un produit</option>
                                <?php foreach ($produits as $produit): ?>
                                    <option value="<?= $produit['id'] ?>"><?= htmlspecialchars($produit['nom']) ?> (Stock: <?= $produit['quantite_stock'] ?>)</option>
                                <?php endforeach; ?>
                            </select>

                            <input type="number" name="quantite" placeholder="Quantité" min="1" required>

                            <select name="client_id" required>
                                <option value="">Sélectionnez un client</option>
                                <?php foreach ($clients as $client): ?>
                                    <option value="<?= $client['id'] ?>"><?= htmlspecialchars($client['nom']) ?> (<?= htmlspecialchars($client['email']) ?>)</option>
                                <?php endforeach; ?>
                            </select>

                            <button type="submit" name="declare_sale" class="btn">Déclarer la vente</button>
                        </form>
                    </div>
                    <div class="iconBx"><ion-icon name="cash-outline"></ion-icon></div>
                </div>
            </div>

            <div class="recentOrders">
                <div class="cardHeader">
                    <h2>Ventes récentes</h2>
                </div>
                <table>
                    <thead>
                    <tr>
                        <th>ID Vente</th>
                        <th>Client</th>
                        <th>Total</th>
                        <th>Date</th>
                        <th>Quantité</th>
                        <th>Supprimer</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ventes as $vente): ?>
                        <tr>
                            <td><?= $vente['id'] ?></td>
                            <td><?= htmlspecialchars($vente['client_nom']) ?></td>
                            <td><?= $vente['total'] ?> €</td>
                            <td><?= $vente['date_vente'] ?></td>
                            <td><?= $vente['quantite'] ?></td>
                            <td>
                                <form action="supprimer_vente.php" method="POST" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette vente ?');">
                                    <input type="hidden" name="vente_id" value="<?= $vente['id'] ?>">
                                    <button type="submit" class="btn-supprimer">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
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
