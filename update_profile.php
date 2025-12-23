<?php
require_once 'db.php';
session_start();

if (!isset($_SESSION['user']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'client') {
    header('Location: login.html');
    exit();
}

$id = $_SESSION['user']['id'];
$nom_complet = trim($_POST['nom_complet']);
$email = trim($_POST['email']);
$adresse = trim($_POST['adresse']);
$telephone = trim($_POST['telephone']);
$ancien_password = $_POST['ancien_password'];
$nouveau_password = $_POST['mot_de_passe'];

$errors = [];

// Vérifier l'ancien mot de passe si un nouveau mot de passe est fourni
if (!empty($nouveau_password)) {
    if (empty($ancien_password)) {
        $errors[] = "Veuillez entrer votre ancien mot de passe pour modifier le mot de passe.";
    } else {
        $stmt_check_password = $pdo->prepare("SELECT password FROM clients WHERE id = ?");
        $stmt_check_password->execute([$id]);
        $user = $stmt_check_password->fetch();

        if ($user && !password_verify($ancien_password, $user['password'])) {
            $errors[] = "L'ancien mot de passe est incorrect.";
        }
    }
}

if (empty($errors)) {
    try {
        $pdo->beginTransaction();

        // Mettre à jour les informations de base
        $stmt_update_info = $pdo->prepare("UPDATE clients SET nom_complet = ?, email = ?, adresse = ?, telephone = ? WHERE id = ?");
        $stmt_update_info->execute([$nom_complet, $email, $adresse, $telephone, $id]);

        $password_updated = false;
        // Mettre à jour le mot de passe seulement si un nouveau mot de passe est fourni et l'ancien est correct
        if (!empty($nouveau_password) && !empty($ancien_password)) {
            $hashed_nouveau_password = password_hash($nouveau_password, PASSWORD_DEFAULT);
            $stmt_update_password = $pdo->prepare("UPDATE clients SET password = ? WHERE id = ?");
            $stmt_update_password->execute([$hashed_nouveau_password, $id]);
            $password_updated = true;
        }

        $pdo->commit();

        // Rediriger vers la page de login si le mot de passe a été changé
        if ($password_updated) {
            header("Location: login.html?success=password_changed");
            exit();
        } else {
            // Récupérer les infos mises à jour pour la session (hors mot de passe)
            $stmt_fetch_updated = $pdo->prepare("SELECT nom_complet, email, adresse, telephone FROM clients WHERE id = ?");
            $stmt_fetch_updated->execute([$id]);
            $updated_user = $stmt_fetch_updated->fetch();

            if ($updated_user) {
                $_SESSION['user']['nom_complet'] = $updated_user['nom_complet'];
                $_SESSION['user']['email'] = $updated_user['email'];
                $_SESSION['user']['adresse'] = $updated_user['adresse'];
                $_SESSION['user']['telephone'] = $updated_user['telephone'];
            }
            header("Location: client_dashboard.php?success=profile_updated");
            exit();
        }

    } catch (PDOException $e) {
        $pdo->rollBack();
        header("Location: client_dashboard.php?error=" . urlencode("Erreur lors de la mise à jour du profil: " . $e->getMessage()));
        exit();
    }
} else {
    header("Location: client_dashboard.php?error=" . urlencode(implode(", ", $errors)));
    exit();
}
?>