<?php
// supprimer_commande.php

session_start();
require_once 'db.php';

// Vérifier que l'utilisateur est administrateur ou client
if (!isset($_SESSION['admin']) && !isset($_SESSION['client'])) {
    header('Location: login.php');
    exit();
}

// Vérifier si l'ID de la commande a été envoyé via le formulaire
if (isset($_POST['commande_id'])) {
    $commande_id = $_POST['commande_id'];

    // Supprimer la commande
    $stmt = $pdo->prepare("DELETE FROM commandes WHERE id = ?");
    $stmt->execute([$commande_id]);

    // Supprimer les produits associés à la commande
    $stmt = $pdo->prepare("DELETE FROM commande_produits WHERE commande_id = ?");
    $stmt->execute([$commande_id]);

    // Rediriger l'utilisateur vers la page de suivi des commandes
    header('Location: suivi.php?success=Commande supprimée avec succès');
    exit();
} else {
    // Si aucune commande ID n'est envoyée
    header('Location: suivi.php?error=Erreur de suppression');
    exit();
}
