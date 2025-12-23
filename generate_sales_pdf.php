<?php
require_once 'vendor/autoload.php';
require_once 'db.php';

// --- 1) Récupération des données de ventes ---
$stmt = $pdo->prepare(
    "SELECT
        DATE(v.date_vente) AS date,
        vd.produit_id,
        vd.quantite,
        vd.prix_unitaire,
        vd.quantite * vd.prix_unitaire AS total,
        p.nom AS nom_produit,
        p.prix_fournisseur,
        l.prix_livraison
    FROM ventes v
    JOIN vente_details vd ON v.id = vd.vente_id
    JOIN produits p ON vd.produit_id = p.id
    LEFT JOIN livraisons l ON v.id = l.commande_id
    WHERE v.date_vente >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
    AND DATE(v.date_vente) <= CURDATE()"
);
$stmt->execute();
$sales_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($sales_data)) {
    echo 'Aucune donnée de vente trouvée pour ce mois.';
    exit;
}

// --- Calculs financiers ---
$benefice_total = 0;
$prix_livraison_total = 0;
foreach ($sales_data as $sale) {
    $benefice_total += ($sale['prix_unitaire'] - $sale['prix_fournisseur']) * $sale['quantite'];
    $prix_livraison_total += $sale['prix_livraison'];
}

$nb_vendeurs = (int) $pdo->query("SELECT COUNT(*) FROM vendeurs")->fetchColumn();
$masse_salariale = $nb_vendeurs * 2000;
$benefice_net = $benefice_total - $masse_salariale - $prix_livraison_total;

$total_commandes = (int) $pdo->query(
    "SELECT COUNT(*) FROM ventes
     WHERE YEAR(date_vente) = YEAR(CURDATE()) AND MONTH(date_vente) = MONTH(CURDATE())"
)->fetchColumn();

$total_produits = (int) $pdo->query("SELECT COUNT(*) FROM produits")->fetchColumn();

// --- Top produits ---
$top_produits = $pdo->query(
    "SELECT p.nom, SUM(vd.quantite) AS total_qte, SUM(vd.quantite * vd.prix_unitaire) AS total_vente
     FROM vente_details vd
     JOIN produits p ON vd.produit_id = p.id
     JOIN ventes v ON vd.vente_id = v.id
     WHERE YEAR(v.date_vente) = YEAR(CURDATE()) AND MONTH(v.date_vente) = MONTH(CURDATE())
     GROUP BY vd.produit_id, p.nom
     ORDER BY total_qte DESC
     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);

// --- Top vendeurs ---
$top_vendeurs = $pdo->query(
    "SELECT u.nom AS vendeur, SUM(vd.quantite * vd.prix_unitaire) AS total_ventes
     FROM ventes v
     JOIN vendeurs u ON v.vendeur_id = u.id
     JOIN vente_details vd ON v.id = vd.vente_id
     WHERE YEAR(v.date_vente) = YEAR(CURDATE()) AND MONTH(v.date_vente) = MONTH(CURDATE())
     GROUP BY v.vendeur_id, u.nom
     ORDER BY total_ventes DESC
     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);

// --- 2) Récupération des commandes ---
$order_stmt = $pdo->prepare(
    "SELECT
    c.id AS commande_id,
    DATE(c.date_commande) AS date_commande,
    p.nom AS nom_produit,
    cd.quantite,
    cd.prix_unitaire,
    (cd.quantite * cd.prix_unitaire) AS total,
    COALESCE(
        (SELECT l.societe FROM livraisons l WHERE l.commande_id = c.id LIMIT 1),
        'Non spécifiée'
    ) AS societe
FROM commandes c
JOIN commande_produits cd ON c.id = cd.commande_id
JOIN produits p ON cd.produit_id = p.id
WHERE YEAR(c.date_commande) = YEAR(CURRENT_DATE())
  AND MONTH(c.date_commande) = MONTH(CURRENT_DATE())"
);
$order_stmt->execute();
$order_data = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($order_data)) {
    echo 'Aucune commande trouvée pour ce mois.';
    exit;
}

// --- 3) Génération du PDF ---
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Téléphoni');
$pdf->SetTitle('Rapport de Ventes');
$pdf->SetAuthor('Téléphoni');
$pdf->SetSubject('Bilan Mensuel des Ventes');
$pdf->SetKeywords('Rapport, Ventes, Téléphoni');

$pdf->SetMargins(15, 27, 15);
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
$pdf->AddPage();

// --- En-tête ---
$pdf->SetFont('helvetica', 'B', 18);
$pdf->Cell(0, 15, 'Rapport de Ventes Mensuel - ' . date('F Y'), 0, 1, 'C');
$pdf->Ln(8);

// --- Section 1 : Récapitulatif ---
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, '1. Récapitulatif du Mois', 0, 1);
$pdf->SetFont('helvetica', '', 12);
$pdf->Cell(0, 6, '- Bénéfice brut : ' . number_format($benefice_total, 2, ',', ' ') . ' €', 0, 1);
$pdf->Cell(0, 6, '- Nombre de vendeurs : ' . $nb_vendeurs, 0, 1);
$pdf->Cell(0, 6, '- Masse salariale : ' . number_format($masse_salariale, 2, ',', ' ') . ' €', 0, 1);
$pdf->Cell(0, 6, '- Bénéfice net : ' . number_format($benefice_net, 2, ',', ' ') . ' €', 0, 1);
$pdf->Cell(0, 6, '- Total commandes : ' . $total_commandes, 0, 1);
$pdf->Cell(0, 6, '- Produits vendus : ' . array_sum(array_column($sales_data, 'quantite')), 0, 1);
$pdf->Cell(0, 6, '- Produits au catalogue : ' . $total_produits, 0, 1);

// --- Section 2 : Détail des ventes ---
$pdf->Ln(8);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, '2. Détail des Ventes par Produit', 0, 1);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetFillColor(230, 230, 230);
$headers = ['Date', 'Produit', 'Quantité', 'Prix Unitaire (€)', 'Total (€)'];
$widths = [25, 40, 20, 30, 30];
foreach ($headers as $i => $h) {
    $pdf->Cell($widths[$i], 7, $h, 1, 0, 'C', 1);
}
$pdf->Ln();
$pdf->SetFont('helvetica', '', 10);
$fill = 0;
foreach ($sales_data as $row) {
    $pdf->Cell($widths[0], 6, $row['date'], 1, 0, 'L', $fill);
    $pdf->Cell($widths[1], 6, $row['nom_produit'], 1, 0, 'L', $fill);
    $pdf->Cell($widths[2], 6, $row['quantite'], 1, 0, 'C', $fill);
    $pdf->Cell($widths[3], 6, number_format($row['prix_unitaire'], 2, ',', ' '), 1, 0, 'R', $fill);
    $pdf->Cell($widths[4], 6, number_format($row['total'], 2, ',', ' '), 1, 0, 'R', $fill);
    $pdf->Ln();
    $fill = !$fill;
}

// --- Section 3 : Détail des commandes ---
$pdf->Ln(6);
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, '3. Détail des Commandes', 0, 1);
$pdf->SetFont('helvetica', 'B', 10);
$order_headers = ['Commande ID', 'Date', 'Produit', 'Quantité', 'Prix Unitaire (€)', 'Total (€)'];
$order_widths = [25, 40, 35, 30, 30, 30];
foreach ($order_headers as $i => $h) {
    $pdf->Cell($order_widths[$i], 7, $h, 1, 0, 'C', 1);
}
$pdf->Ln();
$pdf->SetFont('helvetica', '', 10);
$fill = 0;
foreach ($order_data as $row) {
    $pdf->Cell($order_widths[0], 6, $row['commande_id'], 1, 0, 'L', $fill);
    $pdf->Cell($order_widths[1], 6, $row['date_commande'], 1, 0, 'L', $fill);
    $pdf->Cell($order_widths[2], 6, $row['nom_produit'], 1, 0, 'L', $fill);
    $pdf->Cell($order_widths[3], 6, $row['quantite'], 1, 0, 'C', $fill);
    $pdf->Cell($order_widths[4], 6, number_format($row['prix_unitaire'], 2, ',', ' '), 1, 0, 'R', $fill);
    $pdf->Cell($order_widths[5], 6, number_format($row['total'], 2, ',', ' '), 1, 0, 'R', $fill);
    $pdf->Ln();
    $fill = !$fill;
}

// 4) Top 5 Produits
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, '4. Top 5 Produits (quantité vendue)', 0, 1);
$pdf->SetFont('helvetica', '', 10);
$pdf->SetFillColor(240, 240, 240);
$pdf->SetTextColor(0);
$pdf->SetDrawColor(0, 0, 0);
$pdf->SetLineWidth(0.3);

$top_header = array('Produit', 'Quantité', 'Total Ventes (€)');
$top_w = array(60, 30, 30);
$pdf->SetFont('helvetica', 'B', 10);
for ($i = 0; $i < count($top_header); $i++)
    $pdf->Cell($top_w[$i], 7, $top_header[$i], 1, 0, 'C', 1);
$pdf->Ln();
$pdf->SetFont('helvetica', '', 10);
$fill = 0;
foreach ($top_produits as $row) {
    $pdf->Cell($top_w[0], 6, $row['nom'], 1, 0, 'C', $fill);
    $pdf->Cell($top_w[1], 6, $row['total_qte'], 1, 0, 'C', $fill);
    $pdf->Cell($top_w[2], 6, number_format($row['total_vente'], 2, '.', ' '), 1, 0, 'C', $fill);
    $pdf->Ln();
    $fill = !$fill;
}

// 5) Top 5 Vendeurs
$pdf->SetFont('helvetica', 'B', 14);
$pdf->Cell(0, 10, '5. Top 5 Vendeurs (total ventes)', 0, 1);
$pdf->SetFont('helvetica', '', 10);
$pdf->SetFillColor(240, 240, 240);
$pdf->SetTextColor(0);
$pdf->SetDrawColor(0, 0, 0);
$pdf->SetLineWidth(0.3);

$top_vendeurs_header = array('Vendeur', 'Total Ventes (€)');
$vendeurs_w = array(60, 30);
$pdf->SetFont('helvetica', 'B', 10);
for ($i = 0; $i < count($top_vendeurs_header); $i++)
    $pdf->Cell($vendeurs_w[$i], 7, $top_vendeurs_header[$i], 1, 0, 'C', 1);
$pdf->Ln();
$pdf->SetFont('helvetica', '', 10);
$fill = 0;
foreach ($top_vendeurs as $row) {
    $pdf->Cell($vendeurs_w[0], 6, $row['vendeur'], 1, 0, 'C', $fill);
    $pdf->Cell($vendeurs_w[1], 6, number_format($row['total_ventes'], 2, '.', ' '), 1, 0, 'C', $fill);
    $pdf->Ln();
    $fill = !$fill;
}

// --- 6) Clôture ---
$pdf->Output('rapport_ventes_' . date('Ym') . '.pdf', 'I');
?>
