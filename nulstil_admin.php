<?php
require_once 'database.php';

$brugernavn = 'admin3';
$nytKodeord = 'admin123'; // skift til det kodeord du vil bruge

$hash = password_hash($nytKodeord, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE gs_admins SET password_hash = :hash WHERE brugernavn = :navn");
$stmt->execute([
    ':hash' => $hash,
    ':navn' => $brugernavn
]);

echo "Opdateret! Rækker ændret: " . $stmt->rowCount();