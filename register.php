<?php
require_once 'db.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] === "POST" &&
    isset($_POST['fullname'], $_POST['email'], $_POST['password'], $_POST['confirm-password'], $_POST['role'])) {

    // Données du formulaire
    $role     = $_POST['role'];
    $nom      = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm-password'];
    $tel      = $_POST['phone'] ?? null;
    $adresse  = $_POST['adresse'] ?? null;
    if ($password !== $confirm) {
        echo "<script>alert('Les mots de passe ne correspondent pas.'); window.history.back();</script>";
        exit();
    }


    $role_map = [
        'client' => 'clients',
        'vendeur' => 'vendeurs',
        'fournisseur' => 'fournisseurs'
    ];

    if (!isset($role_map[$role])) {
        echo "<script>alert('Rôle invalide.'); window.history.back();</script>";
        exit();
    }

    $table = $role_map[$role];


    $stmt = $pdo->prepare("SELECT * FROM $table WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo "<script>alert('Email déjà utilisé.'); window.history.back();</script>";
        exit();
    }


    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    if ($role === 'client') {
        $stmt = $pdo->prepare("INSERT INTO clients (nom, email, password, adresse, telephone) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nom, $email, $hashedPassword, $adresse, $tel]);
    } elseif ($role === 'fournisseur') {
        $stmt = $pdo->prepare("INSERT INTO fournisseurs (nom, email, password, entreprise, contact) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$nom, $email, $hashedPassword, 'Entreprise par défaut', $tel]);
    } elseif ($role === 'vendeur') {
        $stmt = $pdo->prepare("INSERT INTO vendeurs (nom, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$nom, $email, $hashedPassword]);
    }

    echo "<script>alert('Compte créé avec succès.'); window.location.href='login.html';</script>";
    exit();
}
?>