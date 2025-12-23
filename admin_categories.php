<?php
// Activer l'affichage des erreurs pour débogage
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'db.php';

$message = "";

// Ajouter une catégorie
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom_categorie'])) {
    $nom = trim($_POST['nom_categorie']);
    if (!empty($nom)) {
        $stmt = $pdo->prepare("INSERT INTO categories (nom) VALUES (?)");
        if ($stmt->execute([$nom])) {
            $message = "✅ Catégorie ajoutée avec succès.";
        } else {
            $message = "❌ Erreur lors de l'ajout de la catégorie.";
        }
    } else {
        $message = "⚠️ Veuillez entrer un nom de catégorie.";
    }
}

// Supprimer une catégorie
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    if ($stmt->execute([$id])) {
        header("Location: admin_categories.php?deleted=1");
        exit();
    } else {
        $message = "❌ Erreur lors de la suppression.";
    }
}

// Message après suppression
if (isset($_GET['deleted'])) {
    $message = "✅ Catégorie supprimée avec succès.";
}

// Récupérer toutes les catégories
$categories = $pdo->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Catégories - Admin</title>
    <link rel="stylesheet" href="style2.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <style>
        .btn-ajouter {
            background-color: #2a2185;
            color: white;
            padding: 10px 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.3s ease;
        }

        .btn-ajouter:hover {
            background-color: #1f1a60;
        }

        .message {
            margin-bottom: 20px;
            font-weight: bold;
            color: green;
        }

        .btn-delete {
            color: red;
            text-decoration: none;
            font-weight: bold;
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
            <li><a href="admin_commandes.php"><span class="icon"><i class="fas fa-shopping-cart"></i></span><span class="title">Commandes</span></a></li>
            <li><a href="admin_utilisateurs.php"><span class="icon"><i class="fas fa-users"></i></span><span class="title">Gestion des Comptes</span></a></li>
            <li><a href="login.html"><span class="icon"><ion-icon name="log-out-outline"></ion-icon></span><span class="title">Déconnexion</span></a></li>
        </ul>
    </div>

    <div class="main">
        <div class="topbar">
            <div class="toggle"><ion-icon name="menu-outline"></ion-icon></div>
            <div class="search">
                <label><input type="text" placeholder="Search here"><ion-icon name="search-outline"></ion-icon></label>
            </div>

            <div class="user"><img src="imge/customer01.jpg" alt=""></div>
        </div>

        <div class="cardBox">
            <div class="card"><div><div class="numbers">Téléphone</div></div><div class="iconBx"><ion-icon name="phone-portrait-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Ordinateur</div></div><div class="iconBx"><ion-icon name="laptop-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Télévision</div></div><div class="iconBx"><ion-icon name="tv-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Autre</div></div><div class="iconBx"><ion-icon name="ellipsis-horizontal-outline"></ion-icon></div></div>
        </div>

        <div class="details">
            <div class="recentOrders">
                <div class="cardHeader">
                    <h2>Gestion des Catégories</h2>
                </div>

                <?php if (!empty($message)): ?>
                    <p class="message"><?= htmlspecialchars($message) ?></p>
                <?php endif; ?>

                <form method="POST" style="display: flex; gap: 10px; margin-bottom: 20px; align-items: center;">
                    <input type="text" name="nom_categorie" placeholder="Nom de la catégorie" required
                           style="padding: 10px; border: 1px solid #ccc; border-radius: 6px; flex: 1;">
                    <button type="submit" class="btn btn-ajouter">
                        <i class="fas fa-plus-circle"></i> Ajouter
                    </button>
                </form>

                <table>
                    <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($categories as $categorie): ?>
                        <tr>
                            <td><?= $categorie['id'] ?></td>
                            <td><?= htmlspecialchars($categorie['nom']) ?></td>
                            <td><a href="?delete=<?= $categorie['id'] ?>" class="btn-delete" onclick="return confirm('Supprimer cette catégorie ?')">Supprimer</a></td>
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
