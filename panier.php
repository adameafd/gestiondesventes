<?php
session_start();
require_once 'db.php';


if (!isset($_SESSION['panier'])) {
    $_SESSION['panier'] = [];
}


if (isset($_GET['remove'])) {
    $id = (int) $_GET['remove'];

    if (isset($_SESSION['panier'][$id])) {
        $quantiteARestituer = $_SESSION['panier'][$id];


        $stmt = $pdo->prepare("UPDATE produits SET quantite_stock = quantite_stock + ? WHERE id = ?");
        $stmt->execute([$quantiteARestituer, $id]);


        unset($_SESSION['panier'][$id]);
    }

    header('Location: panier.php');
    exit();
}


if (isset($_GET['vider']) && $_GET['vider'] == 1) {
    foreach ($_SESSION['panier'] as $productId => $quantite) {
        $stmt = $pdo->prepare("UPDATE produits SET quantite_stock = quantite_stock + ? WHERE id = ?");
        $stmt->execute([$quantite, $productId]);
    }

    $_SESSION['panier'] = [];
    header('Location: panier.php');
    exit();
}

$produits = [];
if (!empty($_SESSION['panier'])) {
    $ids = implode(',', array_keys($_SESSION['panier']));
    $stmt = $pdo->query("SELECT * FROM produits WHERE id IN ($ids)");
    $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    .btn {
        display: inline-block;
        padding: 6px 15px;
        border-radius: 20px;
        text-align: center;
        font-size: 14px;
        font-weight: bold;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        cursor: pointer;
        transition: all 0.3s ease;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.1);
        border: 2px solid transparent;
    }

    .btn:hover {
        transform: translateY(-4px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
    }


    .btn-remove {
        background-color: #e53935;
        color: #fff;
        border-color: #d32f2f;
    }

    .btn-remove:hover {
        background-color: #d32f2f;
        border-color: #b71c1c;
    }


    .btn-clear {
        background-color: #f44336;
        color: #fff;
        border-color: #e53935;
    }

    .btn-clear:hover {
        background-color: #e53935;
        border-color: #d32f2f;
    }


    .btn-continue {
        background-color: #2196f3;
        color: #fff;
        border-color: #1e88e5;
    }

    .btn-continue:hover {
        background-color: #388e3c ;
        border-color: #2c6b2f;
    }


    .btn-order {
        background-color: #388e3c;
        color: #fff;
        border-color: #2c6b2f;
    }

    .btn-order:hover {
        background-color: #1e88e5;
        border-color: #1976d2;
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
            <li><a href="#"><span class="icon"><ion-icon name="home-outline"></ion-icon></span><span class="title">Dashboard</span></a></li>
            <li><a href="catalogue.php"><span class="icon"><ion-icon name="book-outline"></ion-icon></span><span class="title">Catalogue</span></a></li>
            <li><a href="panier.php"><span class="icon"><ion-icon name="cart-outline"></ion-icon></span><span class="title">Panier</span></a></li>
            <li><a href="suivi.php"><span class="icon"><ion-icon name="cube-outline"></ion-icon></span><span class="title">Suivi de la commande</span></a></li>
            <li><a href="login.html"><span class="icon"><ion-icon name="log-out-outline"></ion-icon></span><span class="title">Sign Out</span></a></li>
        </ul>
    </div>
    <div class="main">a
        <div class="topbar">
            <div class="toggle"><ion-icon name="menu-outline"></ion-icon></div>
            <div class="search"><label><input type="text" placeholder="Search here"><ion-icon name="search-outline"></ion-icon></label></div>
            <div class="user"><img src="imge/customer01.jpg" alt=""></div>
        </div>

        <div class="cardBox">
            <div class="card"><div><div class="numbers">Telephone</div></div><div class="iconBx"><ion-icon name="phone-portrait-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Ordinateur</div></div><div class="iconBx"><ion-icon name="laptop-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Television</div></div><div class="iconBx"><ion-icon name="tv-outline"></ion-icon></div></div>
            <div class="card"><div><div class="numbers">Autre</div></div><div class="iconBx"><ion-icon name="ellipsis-horizontal-outline"></ion-icon></div></div>
        </div>
        <div class="details">
            <div class="recentOrders">
                <div class="cardHeader">
                    <h2>🛒 Votre Panier</h2>
                </div>

                <?php if (!empty($produits)) : ?>
                    <table>
                        <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Prix Unitaire</th>
                            <th>Quantité</th>
                            <th>Sous-total</th>
                            <th>Action</th>

                        </tr>
                        </thead>

                        <?php
                        $total = 0;
                        $total = 0;
                        foreach ($produits as $produit):
                            $id = $produit['id'];
                            $quantite = $_SESSION['panier'][$id];
                            $sousTotal = $produit['prix'] * $quantite;
                            $total += $sousTotal;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($produit['nom']) ?></td>
                                <td><?= number_format($produit['prix'], 2, ',', ' ') ?> €</td>
                                <td><?= $quantite ?></td>
                                <td><?= number_format($sousTotal, 2, ',', ' ') ?> €</td>
                                <td>
                                    <a href="panier.php?remove=<?= $id ?>" class="btn btn-remove">🗑️Supprimer🗑️</a>

                                </td>
                            </tr>
                        <?php endforeach; ?>

                        </tbody>
                    </table>

                    <div style="margin-top: 20px; display: flex; justify-content: space-between; align-items: center;">
                        <h3>Total : <span style="color: #2a2185;"><?= number_format($total, 2, ',', ' ') ?> €</span></h3>
                        <div>
                            <a href="catalogue.php" class="btn btn-continue">➕ Continuer les achats</a>
                            <a href="panier.php?vider=1" class="btn btn-clear">🗑️ Vider</a>
                            <a href="commander.php" class="btn btn-order">✅ Commander</a>
                        </div>
                    </div>
                <?php else : ?>
                    <p style="text-align:center; font-size: 1.2rem;">Votre panier est vide 🫙</p>
                    <div style="text-align: center; margin-top: 20px;">
                        <a href="catalogue.php" class="btn">🛍️ Voir le catalogue</a>
                    </div>
                <?php endif; ?>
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
