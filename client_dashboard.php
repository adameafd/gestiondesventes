<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'client') {
    header("Location: login.html");
    exit();
}


$userId = $_SESSION['user']['id'];
$stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$_SESSION['user'] = $user;


if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

$error = "";
$success = "";


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom_complet'])) {
    $nom = trim($_POST['nom_complet']);
    $email = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $adresse = trim($_POST['adresse']);
    $ancien_password = $_POST['ancien_password'];
    $mot_de_passe = $_POST['mot_de_passe'];

    if (!empty($ancien_password)) {
        $stmt = $pdo->prepare("SELECT password FROM clients WHERE id = ?");
        $stmt->execute([$userId]);
        $client = $stmt->fetch();

        if ($client && password_verify($ancien_password, $client['password'])) {

            $update_sql = "UPDATE clients SET nom = ?, email = ?, telephone = ?, adresse = ?";
            $params = [$nom, $email, $telephone, $adresse];


            if (!empty($mot_de_passe)) {
                $mot_de_passe_hache = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                $update_sql .= ", password = ?";
                $params[] = $mot_de_passe_hache;
            }

            $update_sql .= " WHERE id = ?";
            $params[] = $userId;

            $update = $pdo->prepare($update_sql);
            if ($update->execute($params)) {
                $success = "Votre profil a été mis à jour avec succès.";

                $stmt = $pdo->prepare("SELECT id, nom, email, telephone, adresse FROM clients WHERE id = ?"); // Correction: Utiliser 'nom'
                $stmt->execute([$userId]);
                $updated_user = $stmt->fetch(PDO::FETCH_ASSOC);
                $_SESSION['user'] = $updated_user;
            } else {
                $error = "Une erreur est survenue lors de la mise à jour du profil.";
            }
        } else {

            $error = "L'ancien mot de passe est incorrect. Veuillez réessayer.";
        }
    } else {

        $update = $pdo->prepare("UPDATE clients SET nom = ?, email = ?, telephone = ?, adresse = ? WHERE id = ?");
        if ($update->execute([$nom, $email, $telephone, $adresse, $userId])) {
            $success = "Votre profil a été mis à jour avec succès.";

            $_SESSION['user']['nom'] = $nom;
            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['telephone'] = $telephone;
            $_SESSION['user']['adresse'] = $adresse;
        } else {
            $error = "Une erreur est survenue lors de la mise à jour du profil.";
        }
    }

}

$produits = $pdo->query("SELECT * FROM produits")->fetchAll();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $productIdToAdd = $_POST['product_id'];
    $_SESSION['panier'][$productIdToAdd] = ($_SESSION['panier'][$productIdToAdd] ?? 0) + 1;
    header("Location: panier.php");
    exit();
}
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

        .profile-form-container {
            position: absolute;
            top: 60px;
            right: 20px;
            background-color: #f9f9f9;
            border: 1px solid #ccc;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            display: none;
        }

        .profile-form-container label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .profile-form-container input[type="text"],
        .profile-form-container input[type="email"],
        .profile-form-container input[type="tel"],
        .profile-form-container input[type="password"] {
            width: calc(100% - 16px);
            padding: 8px;
            margin-bottom: 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            box-sizing: border-box;
        }

        .profile-form-container button {
            background-color: #3c2b92;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 1em;
            transition: background-color 0.3s ease;
        }

        .profile-form-container button:hover {
            background-color: #2a2185;
        }

        .profile-form-container .form-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .profile-form-container .close-button {
            background: none;
            border: none;
            color: #777;
            font-size: 1.2em;
            cursor: pointer;
        }

        .profile-form-container .close-button:hover {
            color: #333;
        }

        .message {
            padding: 10px;
            margin-bottom: 10px;
            border-radius: 4px;
        }

        .error {
            background-color: #ffe0e0;
            color: #ff0000;
            border: 1px solid #ffaaaa;
        }

        .success {
            background-color: #e0ffe0;
            color: #00aa00;
            border: 1px solid #aaffaa;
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
            <div class="user" onclick="toggleProfileForm()"><img src="imge/customer01.jpg" alt="Profile"></div>

            <div class="profile-form-container" id="profileForm">
                <div class="form-header">
                    <h2>Modifier Profil</h2>
                    <button type="button" class="close-button" onclick="toggleProfileForm()">×</button>
                </div>
                <form id="updateProfileForm" action="" method="POST">
                    <?php if (!empty($error)): ?>
                        <div class="message error"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($success)): ?>
                        <div class="message success"><?= htmlspecialchars($success) ?></div>
                    <?php endif; ?>
                    <label for="nom_complet">Nom complet</label>
                    <input type="text" id="nom_complet" name="nom_complet" value="<?= htmlspecialchars($_SESSION['user']['nom'] ?? '') ?>">

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($_SESSION['user']['email'] ?? '') ?>">

                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" value="<?= htmlspecialchars($_SESSION['user']['telephone'] ?? '') ?>">

                    <label for="adresse">Adresse </label>
                    <input type="text" id="adresse" name="adresse" value="<?= htmlspecialchars($_SESSION['user']['adresse'] ?? '') ?>">

                    <label for="ancien_password">Ancien mot de passe</label>
                    <input type="password" id="ancien_password" name="ancien_password" placeholder="Entrez votre ancien mot de passe pour changer le mot de passe">

                    <label for="mot_de_passe">Nouveau mot de passe</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" placeholder="Laissez vide pour ne pas changer">

                    <button type="submit" class="enregistrer">Enregistrer</button>
                </form>
            </div>
        </div>

        <div class="cardBox">
            <div class="card"><div><div class="numbers">Telephone</div></div><div class="iconBx"><ion-icon name="phone-portrait-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Ordinateur</div></div><div class="iconBx"><ion-icon name="laptop-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Television</div></div><div class="iconBx"><ion-icon name="tv-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Autre</div></div><div class="iconBx"><ion-icon name="ellipsis-horizontal-outline"></ion-icon></div></div>
        </div>

        <div class="details">
            <div class="recentOrders">
                <h1 style="color: #2a2185;">👋 Bienvenue dans votre magasin en ligne</h1>
                <p style="font-size: 1.1rem; color: #444; margin-top: 10px; max-width: 600px;">
                    Merci de votre confiance ! Ici, vous trouverez les meilleurs produits high-tech à prix compétitifs.
                    Explorez notre catalogue, ajoutez vos coups de cœur au panier et passez commande en toute simplicité.
                </p>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="catalogue.php" style="
                        display: inline-block;
                        padding: 10px 20px;
                        background-color: #3c2b92;
                        color: white;
                        text-decoration: none;
                        border-radius: 30px;
                        font-weight: bold;
                        transition: 0.3s ease;
                        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
                    ">
                        🛍️ Accéder au catalogue
                    </a>
                </div>
            </div>

            <div class="recentCustomers">
                <div class="cardHeader">
                    <h2>Recent Products</h2>
                </div>

                <table>
                    <tr>
                        <td width="60px">
                            <div class="imgBx"><img src="imge/16.jpeg" alt=""></div>
                        </td>
                        <td>
                            <h4>iphone 16 <br> <span>a partir de 969$</span></h4>
                        </td>
                    </tr>

                    <tr>
                        <td width="60px">
                            <div class="imgBx"><img src="imge/16.jpeg" alt=""></div>
                        </td>
                        <td>
                            <h4>iphone 16 Plus <br> <span>a partir de 969$</span></h4>
                        </td>
                    </tr>

                    <tr>
                        <td width="60px">
                            <div class="imgBx"><img src="imge/e.jpeg" alt=""></div>
                        </td>
                        <td>
                            <h4>iphone 16e <br> <span>a partir de 719$</span></h4>
                        </td>
                    </tr>

                    <tr>
                        <td width="60px">
                            <div class="imgBx"><img src="imge/air.jpeg" alt=""></div>
                        </td>
                        <td>
                            <h4>MacBook Air <br> <span>a partir de 1 199$</span></h4>
                        </td>
                    </tr>

                    <tr>
                        <td width="60px">
                            <div class="imgBx"><img src="imge/pro.jpeg" alt=""></div>
                        </td>
                        <td>
                            <h4>MacBook Pro <br> <span>a partir de 1 899$</span></h4>
                        </td>
                    </tr>

                    <tr>
                        <td width="60px">
                            <div class="imgBx"><img src="imge/dell.jpeg" alt=""></div>
                        </td>
                        <td>
                            <h4>Dell Pro 13 Plus <br> <span>a partir de 1 717$</span></h4>
                        </td>
                    </tr>

                    <tr>
                        <td width="60px">
                            <div class="imgBx"><img src="imge/tv1.jpeg" alt=""></div>
                        </td>
                        <td>
                            <h4>Tv AI Oled 65  <br> <span>a partir de 1 490$</span></h4>
                        </td>
                    </tr>

                    <tr>
                        <td width="60px">
                            <div class="imgBx"><img src="imge/tv2.jpeg" alt=""></div>
                        </td>
                        <td>
                            <h4>Tv Crystal UHD 65 <br> <span>a partir de 624$</span></h4>
                        </td>
                    </tr>
                </table>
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


    function toggleProfileForm() {
        const profileForm = document.getElementById('profileForm');
        profileForm.style.display = profileForm.style.display === 'none' ? 'block' : 'none';
    }


    document.addEventListener('DOMContentLoaded', function() {
        const profileForm = document.getElementById('profileForm');
        profileForm.style.display = 'none';
    });
</script>

</body>
</html>