<?php
require_once 'db.php';
session_start();

// Liste des catégories dans l'ordre souhaité
$categories = ['Telephone', 'Ordinateur', 'Television', 'Autre'];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_name']) && isset($_POST['stock_quantity']) && isset($_POST['category'])) {
    $productName = htmlspecialchars(trim($_POST['product_name']));
    $stockQuantity = (int) $_POST['stock_quantity'];
    $category = htmlspecialchars(trim($_POST['category']));

    if (empty($productName) || $stockQuantity <= 0 || empty($category)) {
        echo "Tous les champs sont requis et la quantité doit être positive.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO produits (nom, quantite_stock, categorie) VALUES (?, ?, ?)");
            $stmt->execute([$productName, $stockQuantity, $category]);
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        } catch (PDOException $e) {
            echo "Erreur : " . $e->getMessage();
        }
    }
}

try {
    $produits = $pdo->query("SELECT * FROM produits ORDER BY FIELD(categorie, 'Telephone', 'Ordinateur', 'Television', 'Autre')")->fetchAll();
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
        .details {
            display: flex; /* Remove flex to stack items vertically */
            flex-direction: column; /* Ensure vertical stacking */
            width: 100%; /* Make sure it takes full width */
        }

        .product-category {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f8f8f8;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            width: 100%; /* Ensure each category takes full width */
            box-sizing: border-box; /* Include padding and border in the width */
        }

        .product-category h2 {
            margin-top: 0;
            margin-bottom: 15px;
            color: #333;
            border-bottom: 2px solid #ccc;
            padding-bottom: 8px;
        }

        .product-list {
            margin-top: 15px;
        }

        .product-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px dashed #ddd;
            color: #555;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .add-button {
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 10px 15px;
            margin-top: 20px;
            cursor: pointer;
            transition: background-color 0.3s ease;
            display: inline-block;
            text-align: center;
            text-decoration: none;
        }

        .add-button:hover {
            background-color: #0056b3;
        }

        .add-product-container {
            margin-top: 15px;
            padding: 15px;
            border: 1px solid #d1d1d1;
            border-radius: 8px;
            background-color: #fff;
            display: none;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            width: 100%; /* Make the form container full width as well */
            box-sizing: border-box;
        }

        .add-product-container h3 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #333;
        }

        .add-product-container input[type="text"],
        .add-product-container input[type="number"] {
            width: calc(50% - 15px);
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .add-product-container button[type="submit"] {
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 5px;
            padding: 10px 20px;
            cursor: pointer;
            transition: background-color 0.3s ease;
        }

        .add-product-container button[type="submit"]:hover {
            background-color: #1e7e34;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="navigation">
        <ul>
            <li><a href="#"><span class="icon"><ion-icon name="logo-apple"></ion-icon></span><span class="title">Brand Name</span></a></li>
            <li><a href="#"><span class="icon"><ion-icon name="home-outline"></ion-icon></span><span class="title">Dashboard</span></a></li>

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
            <?php foreach ($categories as $categorie): ?>
                <div class="product-category">
                    <h2><?= $categorie ?></h2>
                    <div class="product-list">
                        <?php foreach ($produits as $produit): ?>
                            <?php
                            $cat = strtolower($produit['categorie']);
                            $c = strtolower($categorie);
                            $isAutre = $categorie === 'Autre' && !in_array($cat, ['telephone', 'ordinateur', 'television']);
                            ?>
                            <?php if ($cat === $c || $isAutre): ?>
                                <div class="product-item">
                                    <span><?= htmlspecialchars($produit['nom']) ?></span>
                                    <span>Stock: <?= intval($produit['quantite_stock']) ?></span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <button class="add-button" data-target="add-form-<?= $categorie ?>">Ajouter Produit</button>
                    <div class="add-product-container" id="add-form-<?= $categorie ?>">
                        <h3>Ajouter un produit à <?= $categorie ?></h3>
                        <form method="POST">
                            <input type="hidden" name="category" value="<?= $categorie ?>">
                            <input type="text" name="product_name" placeholder="Nom du produit" required>
                            <input type="number" name="stock_quantity" placeholder="Quantité" required>
                            <button type="submit">Valider</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.add-button').forEach(button => {
        button.addEventListener('click', function () {
            const targetId = this.dataset.target;
            const formContainer = document.getElementById(targetId);
            if (formContainer) {
                formContainer.style.display = 'block';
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