<?php
session_start();
require_once 'database.php';

$fejl = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $brugernavn = $_POST['brugernavn'] ?? '';
    $kode = $_POST['kode'] ?? '';

    $stmt = $pdo->prepare("SELECT admin_id, brugernavn, password_hash FROM gs_admins WHERE brugernavn = :navn");
    $stmt->execute([':navn' => $brugernavn]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($kode, $admin['password_hash'])) {
        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_navn'] = $admin['brugernavn'];
        header('Location: admin.php');
        exit;
    }

    $fejl = 'Forkert brugernavn eller adgangskode.';
}
?>
<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">
    <title>Admin login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Admin login</h1>
    <?php if ($fejl): ?><p><?= htmlspecialchars($fejl) ?></p><?php endif; ?>

    <form method="post">
        <label>Brugernavn: <input type="text" name="brugernavn" required></label><br>
        <label>Adgangskode: <input type="password" name="kode" required></label><br>
        <button type="submit">Log ind</button>
    </form>
</body>
</html>