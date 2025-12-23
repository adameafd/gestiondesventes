<?php
require_once 'db.php';
session_start();

if (
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'vendeur' ||
    !isset($_SESSION['user']['id'])
) {
    header("Location: login.html");
    exit();
}

$vendeur_id = $_SESSION['user']['id'];

// Récupérer les statistiques clés
$total_ventes_aujourdhui = $pdo->query("SELECT SUM(total) FROM ventes WHERE vendeur_id = $vendeur_id AND DATE(date_vente) = CURDATE()")->fetchColumn();
$total_ventes_semaine = $pdo->query("SELECT SUM(total) FROM ventes WHERE vendeur_id = $vendeur_id AND YEARWEEK(date_vente) = YEARWEEK(CURDATE())")->fetchColumn();
$produits_en_stock = $pdo->query("SELECT COUNT(*) FROM produits WHERE quantite_stock > 0")->fetchColumn();
$clients_total = $pdo->query("SELECT COUNT(*) FROM clients")->fetchAll();

// Récupérer les ventes par jour sur le dernier mois
$ventes_par_jour = $pdo->query("SELECT DATE(date_vente) AS jour, SUM(total) AS total_ventes FROM ventes WHERE vendeur_id = $vendeur_id AND date_vente >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH) GROUP BY DATE(date_vente)")->fetchAll();

// Préparer les données pour le graphique
$labels = []; // Dates
$data = [];   // Montants des ventes

foreach ($ventes_par_jour as $vente) {
    $labels[] = $vente['jour'];
    $data[] = $vente['total_ventes'];
}

// Traitement de la mise à jour du profil
$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom_complet'], $_POST['email'], $_POST['ancien_password'])) {
    $nom = trim($_POST['nom_complet']);
    $email = trim($_POST['email']);
    $ancien_password = $_POST['ancien_password'];
    $mot_de_passe = $_POST['mot_de_passe'] ?? ''; // Récupérer le nouveau mot de passe s'il existe

    // Vérification de l'ancien mot de passe
    $stmt_check_pw = $pdo->prepare("SELECT password FROM vendeurs WHERE id = ?");
    $stmt_check_pw->execute([$vendeur_id]);
    $vendeur_data = $stmt_check_pw->fetch();

    if ($vendeur_data) {
        if (password_verify($ancien_password, $vendeur_data['password'])) {
            // L'ancien mot de passe est correct, procéder à la mise à jour
            $update_sql = "UPDATE vendeurs SET nom = ?, email = ?";
            $params = [$nom, $email];

            // Mettre à jour le mot de passe uniquement si un nouveau mot de passe est fourni
            if (!empty($mot_de_passe)) {
                $hashed_password = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                $update_sql .= ", password = ?";
                $params[] = $hashed_password;
            }

            $update_sql .= " WHERE id = ?";
            $params[] = $vendeur_id;

            $stmt_update = $pdo->prepare($update_sql);
            if ($stmt_update->execute($params)) {
                $success = "Profil mis à jour avec succès.";
                // Mettre à jour les infos de session si nécessaire
                $_SESSION['user']['nom'] = $nom;
                $_SESSION['user']['email'] = $email;
            } else {
                $error = "Erreur lors de la mise à jour du profil.";
            }
        } else {
            $error = "L'ancien mot de passe est incorrect.";
        }
    } else {
        $error = "Erreur: Informations du vendeur introuvables.";
    }
}

// Récupérer les informations du vendeur pour pré-remplir le formulaire
$stmt_info = $pdo->prepare("SELECT nom, email FROM vendeurs WHERE id = ?");
$stmt_info->execute([$vendeur_id]);
$vendeur_info = $stmt_info->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Vendeur</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <style>
        .user-form-container {
            position: fixed;
            top: 0;
            right: -400px; /* Initialement caché à droite */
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
            border: none;
            border-radius: 5px;
            padding: 8px 15px;
            cursor: pointer;
            display: block;
            width: 80px;
            margin: 10px auto;
        }
        .user-form-container .close-button:hover {
            background-color: #bbb;
        }
        .main {
            transition: margin-right 0.3s ease-in-out; /* Animation pour le décalage du contenu principal */
        }
        .error {
            color: red;
            margin-bottom: 10px;
        }
        .success {
            color: green;
            margin-bottom: 10px;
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
            <li><a href="vendeur_dashboard.php"><span class="icon"><ion-icon name="home-outline"></ion-icon></span><span class="title">Dashboard</span></a></li>
            <li><a href="gestion_ventes.php"><span class="icon"><ion-icon name="cash-outline"></ion-icon></span><span class="title">Gestion des ventes</span></a></li>
            <li><a href="login.html"><span class="icon"><ion-icon name="log-out-outline"></ion-icon></span><span class="title">Sign Out</span></a></li>
        </ul>
    </div>

    <div class="main">
        <div class="topbar">
            <div class="toggle"><ion-icon name="menu-outline"></ion-icon></div>
            <div class="search"><label><input type="text" placeholder="Search here"><ion-icon name="search-outline"></ion-icon></label></div>
            <div class="user"><img src="imge/customer01.jpg" alt="" id="userIcon"></div> </div>

        <div class="user-form-container" id="userForm">
            <h3>Informations Utilisateur</h3>
            <?php if ($error): ?>
                <p class="error"><?php echo $error; ?></p>
            <?php endif; ?>
            <?php if ($success): ?>
                <p class="success"><?php echo $success; ?></p>
            <?php endif; ?>
            <form method="post">
                <label for="nom_complet">Nom complet:</label>
                <input type="text" id="nom_complet" name="nom_complet" value="<?php echo htmlspecialchars($vendeur_info['nom'] ?? ''); ?>" required>

                <label for="email">Email:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($vendeur_info['email'] ?? ''); ?>" required>

                <label for="ancien_password">Ancien mot de passe (pour modifier):</label>
                <input type="password" id="ancien_password" name="ancien_password" required>

                <label for="mot_de_passe">Nouveau mot de passe:</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe">
                <small>Laissez vide si vous ne souhaitez pas le modifier.</small>

                <button type="submit">Enregistrer les modifications</button>
                <button type="button" id="closeForm" class="close-button">Fermer</button>
            </form>
        </div>

        <div class="cardBox">
            <div class="card">
                <div>
                    <div class="numbers"><?= $total_ventes_aujourdhui ?: 0 ?> €</div>
                    <div class="cardName">Ventes aujourd'hui</div>
                </div>
                <div class="iconBx"><ion-icon name="cash-outline"></ion-icon></div>
            </div>
            <div class="card">
                <div>
                    <div class="numbers"><?= $total_ventes_semaine ?: 0 ?> €</div>
                    <div class="cardName">Ventes cette semaine</div>
                </div>
                <div class="iconBx"><ion-icon name="calendar-outline"></ion-icon></div>
            </div>
            <div class="card">
                <div>
                    <div class="numbers"><?= $produits_en_stock ?></div>
                    <div class="cardName">Produits en stock</div>
                </div>
                <div class="iconBx"><ion-icon name="cube-outline"></ion-icon></div>
            </div>
            <div class="card">
                <div>
                    <div class="numbers"><?= count($clients_total) ?></div>
                    <div class="cardName">Clients enregistrés</div>
                </div>
                <div class="iconBx"><ion-icon name="people-outline"></ion-icon></div>
            </div>
        </div>

        <div class="cardBox">
            <div class="card">
                <div>
                    <div class="numbers">Ventes par jour</div>
                    <canvas id="ventesChart" width="400" height="200"></canvas>
                </div>
                <div class="iconBx"><ion-icon name="bar-chart-outline"></ion-icon></div>
            </div>
        </div>
    </div>
</div>

<script>

        document.addEventListener('DOMContentLoaded', function() {
        const userIcon = document.querySelector('.topbar .user img'); // Cibler spécifiquement l'image
        const userForm = document.getElementById('userForm');
        const closeFormButton = document.getElementById('closeForm');
        const mainContent = document.querySelector('.main');

        if (userIcon && userForm && closeFormButton && mainContent) {
        userIcon.addEventListener('click', function() {
        userForm.style.right = '0';
        mainContent.style.marginRight = '350px';
    });

        closeFormButton.addEventListener('click', function() {
        userForm.style.right = '-400px';
        mainContent.style.marginRight = '0';
    });

        // Fermer le formulaire si on clique en dehors
        mainContent.addEventListener('click', function(event) {
        if (!userForm.contains(event.target) && event.target !== userIcon) {
        userForm.style.right = '-400px';
        mainContent.style.marginRight = '0';
    }
    });
    } else {
        console.error("Un ou plusieurs éléments nécessaires (userIcon, userForm, closeForm, mainContent) n'ont pas été trouvés dans le DOM.");
    }
    });

        // Données récupérées depuis PHP pour le graphique
        const labels = <?php echo json_encode($labels); ?>;
        const data = <?php echo json_encode($data); ?>;

        // Créer le graphique
        const ctx = document.getElementById('ventesChart').getContext('2d');
        const ventesChart = new Chart(ctx, {
        type: 'line',
        data: {
        labels: labels,
        datasets: [{
        label: 'Ventes par jour',
        data: data,
        backgroundColor: 'rgba(54, 162, 235, 0.2)',
        borderColor: 'rgba(54, 162, 235, 1)',
        borderWidth: 1
    }]
    },
        options: {
        responsive: true,
        plugins: {
        title: {
        display: true,
        text: 'Ventes par jour du dernier mois'
    },
        tooltip: {
        callbacks: {
        label: function(tooltipItem) {
        return tooltipItem.raw + ' €';
    }
    }
    }
    },
        scales: {
        x: {
        title: {
        display: true,
        text: 'Date'
    }
    },
        y: {
        title: {
        display: true,
        text: 'Montant des ventes (€)'
    },
        beginAtZero: true
    }
    }
    }
    });

        // Menu toggle
        let toggle = document.querySelector(".toggle");
        let navigation = document.querySelector(".navigation");
        let main = document.querySelector(".main");

        toggle.onclick = function() {
        navigation.classList.toggle("active");
        main.classList.toggle("active");
    }

        let list = document.querySelectorAll(".navigation li");
        function activeLink() {
        list.forEach((item) => item.classList.remove("hovered"));
        this.classList.add("hovered");
    }
        list.forEach((item) => item.addEventListener("mouseover", activeLink));
</script>
</script>

</body>
</html>