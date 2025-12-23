<?php
require_once 'db.php';

// ✅ Démarrer la session
session_start();

// ✅ Vérifier que l'utilisateur est un vendeur
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'vendeur') {
    header("Location: login.html");
    exit();
}

// ✅ Vérifier que l'ID de la vente est fourni
if (isset($_POST['vente_id'])) {
    $vente_id = (int)$_POST['vente_id'];

    // 🔄 Supprimer la vente de la table `vente_details`
    $stmt = $pdo->prepare("DELETE FROM vente_details WHERE vente_id = ?");
    $stmt->execute([$vente_id]);

    // 🔄 Supprimer la vente de la table `ventes`
    $stmt = $pdo->prepare("DELETE FROM ventes WHERE id = ?");
    $stmt->execute([$vente_id]);

    // ✅ Retourner à la page des ventes après la suppression
    header("Location: vendeur_dashboard.php");
    exit();
} else {
    // ✅ Si pas d'ID fourni, rediriger vers le tableau de bord
    header("Location: vendeur_dashboard.php");
    exit();
}
