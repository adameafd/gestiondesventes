<?php
require_once 'db.php';
session_start();

// Récupérer dynamiquement les catégories depuis la base de données
$categories = $pdo->query("SELECT nom FROM categories ORDER BY id DESC")->fetchAll(PDO::FETCH_COLUMN);

// Traitement d'ajout de produit
if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['product_name'], $_POST['stock_quantity'], $_POST['category'], $_POST['prix_propose'])
) {
    $productName = htmlspecialchars(trim($_POST['product_name']));
    $stockQuantity = (int) $_POST['stock_quantity'];
    $category = htmlspecialchars(trim($_POST['category']));
    $prixPropose = (float) $_POST['prix_propose'];

    if (empty($productName) || $stockQuantity <= 0 || empty($category)) {
        echo "Tous les champs sont requis et la quantité doit être positive.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO produits (nom, quantite_stock, categorie, prix_propose, valide) VALUES (?, ?, ?, ?, 0)");
            $stmt->execute([$productName, $stockQuantity, $category, $prixPropose]);
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } catch (PDOException $e) {
            echo "Erreur : " . $e->getMessage();
        }
    }
}

// Traitement de mise à jour de stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id']) && isset($_POST['new_stock_quantity'])) {
    $productId = (int) $_POST['product_id'];
    $newStockQuantity = (int) $_POST['new_stock_quantity'];

    if ($newStockQuantity <= 0) {
        echo "La quantité doit être positive.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE produits SET quantite_stock = ? WHERE id = ?");
            $stmt->execute([$newStockQuantity, $productId]);
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } catch (PDOException $e) {
            echo "Erreur : " . $e->getMessage();
        }
    }
}

try {
    $produits = $pdo->query("SELECT * FROM produits ORDER BY id DESC")->fetchAll();
} catch (PDOException $e) {
    echo "Erreur de récupération : " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Fournisseur</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto&display=swap">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <link rel="stylesheet" href="style.css">
    <style>
        .details { display: flex; flex-direction: column; width: 100%; }
        .product-category { margin-bottom: 30px; padding: 20px; border: 1px solid #e0e0e0; border-radius: 8px; background-color: #f8f8f8; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05); width: 100%; box-sizing: border-box; }
        .product-category h2 { margin-top: 0; margin-bottom: 15px; color: #333; border-bottom: 2px solid #ccc; padding-bottom: 8px; }
        .product-list { margin-top: 15px; }
        .product-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px dashed #ddd; color: #555; flex-wrap: wrap; }
        .product-item:last-child { border-bottom: none; }
        .edit-stock-container { margin-top: 10px; width: 100%; display: none; }
        .edit-stock-container input[type="number"] { padding: 5px; margin-right: 10px; border: 1px solid #ccc; border-radius: 4px; }
        .edit-stock-container button { padding: 5px 10px; background-color: #1e7e34; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .add-button { background-color: #2a2185; color: white; border: none; border-radius: 5px; padding: 10px 15px; margin-top: 20px; cursor: pointer; transition: background-color 0.3s ease; display: inline-block; text-align: center; text-decoration: none; }
        .add-button:hover { background-color: #2a2185; }
        .add-product-container { margin-top: 15px; padding: 15px; border: 1px solid #d1d1d1; border-radius: 8px; background-color: #fff; display: none; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05); width: 100%; box-sizing: border-box; }
        .add-product-container h3 { margin-top: 0; margin-bottom: 10px; color: #333; }
        .add-product-container input[type="text"], .add-product-container input[type="number"] { width: calc(50% - 15px); padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        .add-product-container button[type="submit"] { background-color: #2a2185; color: white; border: none; border-radius: 5px; padding: 10px 20px; cursor: pointer; transition: background-color 0.3s ease; }
        .add-product-container button[type="submit"]:hover { background-color: #1e7e34; }
        .edit-stock-button { background-color: #ffa500; color: white; border: none; border-radius: 4px; padding: 5px 10px; cursor: pointer; }
        .edit-stock-button:hover { background-color: #e69500; }
        .user-form-container {
            position: fixed;
            top: 0;
            right: -400px;
            width: 350px;
            height: 100%;
            background-color: #f9f9f9;
            border-left: 1px solid #d1d1d1;
            padding: 20px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            overflow-y: auto;
            transition: right 0.3s ease-in-out;
            box-sizing: border-box;
        }
        .user-form-container h3 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #333;
            border-bottom: 2px solid #ccc;
            padding-bottom: 8px;
        }
        .user-form-container label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: bold;
        }
        .user-form-container input[type="text"],
        .user-form-container input[type="email"],
        .user-form-container input[type="tel"],
        .user-form-container input[type="password"] {
            width: calc(100% - 16px);
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }
        .user-form-container button {
            padding: 10px 20px;
            background-color: #2a2185;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            display: block;
            width: 100%;
            margin-bottom: 10px;
            box-sizing: border-box;
        }
        .user-form-container button:hover {
            background-color: #1e7e34;
        }
        .user-form-container .close-button {
            background-color: #ccc;
            color: #333;
        }
        .user-form-container .close-button:hover {
            background-color: #bbb;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="navigation">
        <ul>
            <li><a href="#"><span class="icon"><ion-icon name="logo-apple"></ion-icon></span><span class="title">Telephoni</span></a></li>
            <li><a href="#"><span class="icon"><ion-icon name="home-outline"></ion-icon></span><span class="title">Dashboard</span></a></li>
            <li><a href="login.html"><span class="icon"><ion-icon name="log-out-outline"></ion-icon></span><span class="title">Déconnexion</span></a></li>
        </ul>
    </div>


    <div class="main">
        <div class="topbar">
            <div class="toggle"><ion-icon name="menu-outline"></ion-icon></div>
            <div class="search"><label><input type="text" placeholder="Search here"><ion-icon name="search-outline"></ion-icon></label></div>
            <div class="user"><img src="imge/customer01.jpg" alt="" id="userIcon"></div>
        </div>

        <div class="user-form-container" id="userForm">
            <h3>Informations Utilisateur</h3>
            <form method="POST">
                <label for="nom_complet">Nom complet</label>
                <input type="text" id="nom_complet" name="nom_complet" value="<?= htmlspecialchars($_SESSION['user']['nom'] ?? '') ?>">

                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($_SESSION['user']['email'] ?? '') ?>">

                <label for="telephone">Téléphone</label>
                <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($_SESSION['user']['telephone'] ?? '') ?>">

                <label for="ancien_password">Ancien mot de passe</label>
                <input type="password" id="ancien_password" name="ancien_password" placeholder="Entrez votre ancien mot de passe pour changer le mot de passe">

                <label for="mot_de_passe">Nouveau mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" placeholder="Laissez vide pour ne pas changer">

                <button type="submit" class="enregistrer">Enregistrer</button>
                <button type="button" id="closeForm" class="close-button">Fermer</button>
            </form>
        </div>

        <div class="details">
            <?php foreach ($categories as $categorie): ?>
                <div class="product-category">
                    <h2><?= htmlspecialchars($categorie) ?></h2>
                    <div class="product-list">
                        <?php foreach ($produits as $produit): ?>
                            <?php if ($produit['categorie'] === $categorie): ?>
                                <div class="product-item">
                                    <span><?= htmlspecialchars($produit['nom']) ?></span>
                                    <span>Stock: <?= intval($produit['quantite_stock']) ?></span>
                                    <span>Prix proposé : <?= number_format($produit['prix_propose'], 2, ',', ' ') ?> €</span>
                                    <button class="edit-stock-button" data-target="edit-form-<?= $produit['id'] ?>">Modifier le stock</button>
                                    <div class="edit-stock-container" id="edit-form-<?= $produit['id'] ?>">
                                        <form method="POST">
                                            <input type="hidden" name="product_id" value="<?= $produit['id'] ?>">
                                            <input type="number" name="new_stock_quantity" placeholder="Nouvelle quantité" required>
                                            <button type="submit">Mettre à jour</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <button class="add-button" data-target="add-form-<?= htmlspecialchars($categorie) ?>">Ajouter Produit</button>
                    <div class="add-product-container" id="add-form-<?= htmlspecialchars($categorie) ?>">
                        <h3>Ajouter un produit à <?= htmlspecialchars($categorie) ?></h3>
                        <form method="POST">
                            <input type="hidden" name="category" value="<?= htmlspecialchars($categorie) ?>">
                            <input type="text" name="product_name" placeholder="Nom du produit" required>
                            <input type="number" name="stock_quantity" placeholder="Quantité" required>
                            <input type="number" name="prix_propose" placeholder="Prix proposé (€)" step="0.01" required>
                            <button type="submit">Valider</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const userIcon = document.getElementById('userIcon');
        const userForm = document.getElementById('userForm');
        const closeFormButton = document.getElementById('closeForm');
        const mainContent = document.querySelector('.main'); // To adjust margin

        userIcon.addEventListener('click', function() {
            userForm.style.right = '0';
            mainContent.style.marginRight = '350px'; // Adjust margin to prevent overlap
            userForm.style.display = 'block'; // Ensure it's visible if it was initially hidden by other logic
        });

        closeFormButton.addEventListener('click', function() {
            userForm.style.right = '-400px'; // Slide it out
            mainContent.style.marginRight = '0';
        });

        // Close the form when clicking outside the main content area
        mainContent.addEventListener('click', function(event) {
            if (!userForm.contains(event.target) && event.target !== userIcon) {
                userForm.style.right = '-400px';
                mainContent.style.marginRight = '0';
            }
        });
    });

    document.querySelectorAll('.add-button').forEach(button => {
        button.addEventListener('click', function () {
            const targetId = this.dataset.target;
            const formContainer = document.getElementById(targetId);
            if (formContainer) {
                formContainer.style.display = 'block';
            }
        });
    });

    document.querySelectorAll('.edit-stock-button').forEach(button => {
        button.addEventListener('click', function () {
            const targetId = this.dataset.target;
            const formContainer = document.getElementById(targetId);
            if (formContainer) {
                formContainer.style.display = formContainer.style.display === 'block' ? 'none' : 'block';
            }
        });
    });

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