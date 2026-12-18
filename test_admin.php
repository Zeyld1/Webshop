<?php
require_once 'database.php';

$brugernavn = 'admin3';
$kodeord    = 'DIT_KODEORD_HER';

$stmt = $pdo->prepare("SELECT admin_id, brugernavn, password_hash FROM gs_admins WHERE brugernavn = :navn");
$stmt->execute([':navn' => $brugernavn]);
$admin = $stmt->fetch();

var_dump($admin);
if ($admin) {
    var_dump(password_verify($kodeord, $admin['password_hash']));
}