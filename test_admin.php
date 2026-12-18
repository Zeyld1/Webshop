<?php
require_once 'database.php';

$brugernavn = 'admin3'; // skift til det brugernavn du tester
$kodeord    = '$2y$12$ig3xSCI1c4OH3.AN/5CpD.yd6bReaaYHmF5xSeKZgF7nzWKW6Olf.';

$stmt = $pdo->prepare("SELECT admin_id, brugernavn, password_hash FROM gs_admins WHERE brugernavn = :navn");
$stmt->execute([':navn' => $brugernavn]);
$admin = $stmt->fetch();

var_dump($admin);
if ($admin) {
    var_dump(password_verify($kodeord, $admin['password_hash']));
}