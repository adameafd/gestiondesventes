<?php
// Connexion à la base de données
$host = 'localhost';
$user = 'root';
$password = '';
$dbname = 'magasin_db';

$conn = new mysqli($host, $user, $password, $dbname);
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// ----- AJOUT D'UN UTILISATEUR -----
if (isset($_POST['ajouter_user'])) {
    $nom = $_POST['nom'];
    $email = $_POST['email'];
    $mot_de_passe = password_hash($_POST['mot_de_passe'], PASSWORD_DEFAULT);
    $type = $_POST['type_utilisateur']; // clients, fournisseurs, vendeurs

    if (in_array($type, ['clients', 'fournisseurs', 'vendeurs'])) {
        $stmt = $conn->prepare("INSERT INTO $type (nom, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $nom, $email, $mot_de_passe);
        $stmt->execute();
        $stmt->close();
    }
}

// ----- SUPPRESSION D'UN UTILISATEUR -----
if (isset($_POST['supprimer_user'])) {
    $id = $_POST['user_id'];
    $type = $_POST['user_type'];
    if (in_array($type, ['clients', 'fournisseurs', 'vendeurs'])) {
        $stmt = $conn->prepare("DELETE FROM $type WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
    }
}

// ----- RÉCUPÉRATION DE TOUS LES UTILISATEURS -----
$users = [];
foreach (['clients', 'fournisseurs', 'vendeurs'] as $table) {
    $result = $conn->query("SELECT id, nom, email FROM $table");
    while ($row = $result->fetch_assoc()) {
        $row['type'] = ucfirst($table); // Pour afficher Client / Fournisseur / Vendeur
        $row['table'] = $table; // Permet de savoir dans quelle table chercher pour la suppression
        $users[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des Comptes - Admin</title>
    <link rel="stylesheet" href="style2.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <link rel="stylesheet" href="style.css">
    <style>
        .details {
            display: flex;
            flex-direction: column;
            width: 100%;
        }

        .product-category {
            margin-bottom: 30px;
            padding: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            background-color: #f8f8f8;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            width: 100%;
            box-sizing: border-box;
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
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px dashed #ddd;
            color: #555;
            flex-wrap: wrap;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .edit-stock-container {
            margin-top: 10px;
            width: 100%;
            display: none;
        }

        .edit-stock-container input[type="number"] {
            padding: 5px;
            margin-right: 10px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .edit-stock-container button {
            padding: 5px 10px;
            background-color: #1e7e34;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .add-button {
            background-color: #2a2185;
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
            background-color: #2a2185;
        }

        .add-product-container {
            margin-top: 15px;
            padding: 15px;
            border: 1px solid #d1d1d1;
            border-radius: 8px;
            background-color: #fff;
            display: none;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.05);
            width: 100%;
            box-sizing: border-box;
        }

        .add-product-container h3 {
            margin-top: 0;
            margin-bottom: 10px;
            color: #333;
        }

        .add-product-container input[type="text"],
        .add-product-container input[type="number"],
        .add-product-container input[type="email"],
        .add-product-container input[type="password"],
        .add-product-container select {
            width: calc(50% - 15px);
            padding: 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .add-product-container button[type="submit"] {
            background-color: #2a2185;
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

        .edit-stock-button {
            background-color: #ffa500;
            color: white;
            border: none;
            border-radius: 4px;
            padding: 5px 10px;
            cursor: pointer;
        }

        .edit-stock-button:hover {
            background-color: #e69500;
        }

        /* Styles spécifiques pour la table de gestion des comptes */
        .gestion-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        .gestion-table th, .gestion-table td {
            padding: 10px;
            border: 1px solid #ccc;
            text-align: left;
        }
        .gestion-table th {
            background-color: #f2f2f2;
        }
        .gestion-table button {
            padding: 6px 10px;
            background-color: red;
            color: white;
            border: none;
            cursor: pointer;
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


            <!-- ===== GESTION DES COMPTES ===== -->
            <div class="product-category">
                <h2>Gestion des Comptes</h2>
                <!-- Bouton d'affichage du formulaire d'ajout d'utilisateur -->
                <button class="add-button" data-target="add-form-user">Ajouter Utilisateur</button>
                <div class="add-product-container" id="add-form-user">
                    <h3>Ajouter un Utilisateur</h3>
                    <form method="POST">
                        <input type="text" name="nom" placeholder="Nom" required>
                        <input type="email" name="email" placeholder="Email" required>
                        <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
                        <select name="type_utilisateur" required>
                            <option value="">-- Type d'utilisateur --</option>
                            <option value="clients">Client</option>
                            <option value="fournisseurs">Fournisseur</option>
                            <option value="vendeurs">Vendeur</option>
                        </select>
                        <button type="submit" name="ajouter_user">Ajouter</button>
                    </form>
                </div>
                <h3>Liste des Utilisateurs</h3>
                <table class="gestion-table">
                    <tr>
                        <th>ID</th>
                        <th>Nom</th>
                        <th>Email</th>
                        <th>Type</th>
                        <th>Action</th>
                    </tr>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= $user['id'] ?></td>
                            <td><?= htmlspecialchars($user['nom']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= $user['type'] ?></td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Confirmer suppression ?');" style="display:inline;">
                                    <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                                    <input type="hidden" name="user_type" value="<?= $user['table'] ?>">
                                    <button type="submit" name="supprimer_user">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
            <!-- ===== FIN GESTION DES COMPTES ===== -->
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('.add-button').forEach(button => {
        button.addEventListener('click', function () {
            const targetId = this.dataset.target;
            const formContainer = document.getElementById(targetId);
            if (formContainer) {
                // Afficher ou masquer le container
                formContainer.style.display = formContainer.style.display === 'block' ? 'none' : 'block';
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