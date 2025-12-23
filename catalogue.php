<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $productId = (int) $_POST['product_id'];

    $stmt = $pdo->prepare("SELECT quantite_stock FROM produits WHERE id = ?");
    $stmt->execute([$productId]);
    $produit = $stmt->fetch();

    if ($produit && $produit['quantite_stock'] > 0) {
        if (!isset($_SESSION['panier'][$productId])) {
            $_SESSION['panier'][$productId] = 1;
        } else {
            $_SESSION['panier'][$productId]++;
        }

        $update = $pdo->prepare("UPDATE produits SET quantite_stock = quantite_stock - 1 WHERE id = ?");
        $update->execute([$productId]);
    }

    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}
$categories = $pdo->query("SELECT nom FROM categories ORDER BY nom ASC")->fetchAll(PDO::FETCH_COLUMN);

$produits = $pdo->query("SELECT * FROM produits WHERE valide = 1")->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Client</title>
    <link rel="stylesheet" href="style.css">
    <script type="module" src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.esm.js"></script>
    <script nomodule src="https://unpkg.com/ionicons@5.5.2/dist/ionicons/ionicons.js"></script>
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
            <div class="card"><div><div class="numbers">Téléphone</div></div><div class="iconBx"><ion-icon name="phone-portrait-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Ordinateur</div></div><div class="iconBx"><ion-icon name="laptop-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Télévision</div></div><div class="iconBx"><ion-icon name="tv-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Autre</div></div><div class="iconBx"><ion-icon name="ellipsis-horizontal-outline"></ion-icon></div></div>
        </div>
        <div class="details">
            <div class="recentOrders">
                <?php
                foreach ($categories as $categorie) {
                    echo '<div class="cardHeader">';
                    echo "<h2>$categorie</h2>";
                    echo '<a href="#" class="btn">View All</a>';
                    echo '</div>';

                    echo '<table><thead><tr><td>Nom</td><td>Prix</td><td>Stock</td><td>Status</td><td>Panier</td></tr></thead><tbody>';

                    foreach ($produits as $produit) {
                        $cat = strtolower($produit['categorie']);
                        $c = strtolower($categorie);

                        if ($cat === $c) {
                            echo "<tr>";
                            echo "<td>" . htmlspecialchars($produit['nom']) . "</td>";
                            echo "<td>" . number_format($produit['prix'], 2) . " €</td>";
                            echo "<td>" . intval($produit['quantite_stock']) . "</td>";

                            $etat = $produit['quantite_stock'] > 0 ? 'Disponible' : 'Rupture';
                            $class = $produit['quantite_stock'] > 0 ? 'delivered' : 'return';
                            echo "<td><span class='status $class'>$etat</span></td>";
                            echo "<td>";
                            if ($produit['quantite_stock'] > 0) {
                                echo "<form method='POST' action='' style='display:inline;'>
                                        <input type='hidden' name='product_id' value='{$produit['id']}'>
                                        <button type='submit' class='btn'>Ajouter</button>
                                    </form>";
                            } else {
                                echo "<button class='btn' disabled style='background-color: grey; cursor: not-allowed;'>Indisponible</button>";
                            }
                            echo "</td>";
                            echo "</tr>";
                        }
                    }

                    echo '</tbody></table>';
                }
                ?>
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
