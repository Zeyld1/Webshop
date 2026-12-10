<?php
require_once 'database.php';

$sql = "
    SELECT 
        k.kategori_id,
        k.navn,
        COUNT(p.produkt_id) AS antal_produkter
    FROM gs_kategorier k
    LEFT JOIN gs_produkter p ON k.kategori_id = p.kategori_id
    GROUP BY k.kategori_id, k.navn
    ORDER BY k.kategori_id ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$kategorier = $stmt->fetchAll();
?>