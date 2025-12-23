<?php
require_once 'db.php';
header('Content-Type: application/json');


session_start();


if (empty($_SESSION['est_admin']) || $_SESSION['est_admin'] !== true) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.nom AS produit_nom, c.nom AS categorie_nom 
        FROM produits p
        JOIN categories c ON p.categorie_id = c.id
        WHERE p.etat = 'en rupture'
    ");
    $stmt->execute();
    $produits_rupture = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'count' => count($produits_rupture),
        'produits' => $produits_rupture,
        'last_check' => date('H:i:s')
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur de base de données', 'details' => $e->getMessage()]);
}
?>
