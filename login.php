<?php
require_once 'db.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['email'], $_POST['password'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $roles = [
        'admin' => 'admins',
        'vendeur' => 'vendeurs',
        'fournisseur' => 'fournisseurs',
        'client' => 'clients'
    ];

    foreach ($roles as $roleKey => $table) {
        $stmt = $pdo->prepare("SELECT * FROM $table WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            echo "Tentative pour le rôle : $roleKey<br>";
            echo "Email : " . htmlspecialchars($email) . "<br>";
            echo "Mot de passe tapé : " . htmlspecialchars($password) . "<br>";
            echo "Hash dans la base : " . $user['password'] . "<br>";

            if (password_verify($password, $user['password'])) {
                $_SESSION['user'] = $user;
                $_SESSION['role'] = $roleKey;

                echo "Connexion réussie en tant que $roleKey ! Redirection en cours...";

                header("Location: {$roleKey}_dashboard.php");
                exit();
            } else {
                echo "Mot de passe invalide pour ce rôle<br>";
            }
        }
    }

    echo "<script>alert('Email ou mot de passe incorrect'); window.history.back();</script>";
}
?>
