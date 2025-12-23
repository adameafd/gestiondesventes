<?php
require_once 'db.php';

// Récupération des statistiques clés
$total_ventes_aujourdhui = $pdo->query("SELECT SUM(total) FROM ventes WHERE DATE(date_vente) = CURDATE()")->fetchColumn();
$total_ventes_semaine = $pdo->query("SELECT SUM(total) FROM ventes WHERE YEARWEEK(date_vente) = YEARWEEK(CURDATE())")->fetchColumn();
$produits_en_stock      = $pdo->query("SELECT COUNT(*) FROM produits WHERE quantite_stock > 0")->fetchColumn();
$clients_total          = $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();

// Récupération des ventes par jour sur le dernier mois
$ventes_par_jour = $pdo->query("
    SELECT DATE(date_vente) AS jour, SUM(total) AS total_ventes
    FROM ventes
    WHERE date_vente >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
    GROUP BY DATE(date_vente)
")->fetchAll();

// Préparation des données pour le graphique
$labels = [];
$data   = [];
foreach ($ventes_par_jour as $vente) {
    $labels[] = $vente['jour'];
    $data[]   = $vente['total_ventes'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <style>
        /* Ajustement rapide pour les cards côte-à-côte */
        .cardBox { display: flex; gap: 20px; flex-wrap: wrap; }
        .card { flex: 1; min-width: 280px; padding: 20px; background: #fff; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
        .btn-download {
            padding: 12px 20px;
            background-color: #2ecc71;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
        }
        .btn-download:hover { background-color: #27ae60; }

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
    <!-- Navigation -->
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

    <!-- Main -->
    <div class="main">
        <div class="topbar">
            <div class="toggle"><ion-icon name="menu-outline"></ion-icon></div>
            <div class="search"><label><input type="text" placeholder="Search here"><ion-icon name="search-outline"></ion-icon></label></div>
            <div class="notification">
                <div class="notification" onclick="toggleNotifications()">
                    <i class="fas fa-bell"></i>
                    <span class="badge">3</span> <!-- Exemple : 3 notifications -->
                </div>
                <div class="dropdown" id="notificationDropdown"></div>
            </div>

            <div class="user"><img src="imge/customer01.jpg" alt=""></div>
        </div>

        <!-- Statistiques Clés -->
        <div class="cardBox">
            <div class="card">
                <div class="numbers"><?= $total_ventes_aujourdhui ?: 0 ?> €</div>
                <div class="cardName">Ventes aujourd'hui</div>
            </div>
            <div class="card">
                <div class="numbers"><?= $total_ventes_semaine ?: 0 ?> €</div>
                <div class="cardName">Ventes cette semaine</div>
            </div>
            <div class="card">
                <div class="numbers"><?= $produits_en_stock ?></div>
                <div class="cardName">Produits en stock</div>
            </div>
            <div class="card">
                <div class="numbers"><?= $clients_total ?></div>
                <div class="cardName">Clients enregistrés</div>
            </div>
        </div>

        <!-- Graphique + Bouton Télécharger PDF -->
        <div class="cardBox">
            <!-- Graphique -->
            <div class="card" style="flex:2;">
                <div class="numbers">Ventes par jour</div>
                <canvas id="ventesChart" width="400" height="200"></canvas>
            </div>
            <!-- Bouton PDF -->
            <div class="card" style="flex:1; display:flex; align-items:center; justify-content:center;">
                <form action="generate_sales_pdf.php" method="post" target="_blank">
                    <button type="submit" class="btn-download">
                        📄 Télécharger le rapport du mois (PDF)
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>

<script>
    // Données récupérées depuis PHP
    const labels = <?php echo json_encode($labels); ?>;
    const data   = <?php echo json_encode($data); ?>;

    // Créer le graphique
    const ctx = document.getElementById('ventesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Ventes par jour',
                data: data,
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                borderColor:     'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend:  { position: 'top' },
                title:   { display: true, text: 'Ventes par jour sur le dernier mois' }
            }
        }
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
    function toggleNotifications() {
        const dropdown = document.getElementById('notificationDropdown');
        dropdown.style.display = (dropdown.style.display === 'block') ? 'none' : 'block';
    }

    // Fermer si clic en dehors
    window.addEventListener('click', function(e) {
        const notif = document.querySelector('.notification');
        if (!notif.contains(e.target)) {
            document.getElementById('notificationDropdown').style.display = 'none';
        }
    });
    function loadNotifications() {
        fetch('get_notifications.php')
            .then(response => response.json())
            .then(data => {
                const dropdown = document.getElementById('notificationDropdown');
                dropdown.innerHTML = '';

                if (data.length === 0) {
                    dropdown.innerHTML = '<p>Aucune notification</p>';
                } else {
                    data.forEach(msg => {
                        const p = document.createElement('p');

                        if (msg.includes('vente')) {
                            p.style.color = '#2ecc71'; // vert pour les ventes
                        } else if (msg.includes('commande')) {
                            p.style.color = '#3498db'; // bleu pour les commandes
                        } else if (msg.includes('client')) {
                            p.style.color = '#f39c12'; // orange pour les clients
                        } else {
                            p.style.color = '#e74c3c'; // rouge pour ruptures ou autres
                        }

                        p.textContent = msg;
                        dropdown.appendChild(p);
                    });
                }

                // Met à jour le badge
                const badge = document.querySelector('.notification .badge');
                const previousCount = parseInt(badge.textContent);

                badge.textContent = data.length;

// Ajoute un effet visuel si le nombre change
                if (previousCount !== data.length) {
                    badge.classList.add('pulse');
                    setTimeout(() => badge.classList.remove('pulse'), 500);
                }

            })
            .catch(error => {
                console.error('Erreur de chargement des notifications :', error);
            });
    }

    // Recharger toutes les 10 secondes
    setInterval(loadNotifications, 10000);

    // Charger immédiatement au démarrage
    loadNotifications();

</script>
</body>
</html>