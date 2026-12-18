<?php
session_start();
require_once 'database.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE gs_ordrer SET status = :status WHERE ordre_id = :id");
    $stmt->execute([
        ':status' => $_POST['status'],
        ':id'     => (int) $_POST['ordre_id'],
    ]);
    header('Location: admin_ordrer.php');
    exit;
}

$ordrer = $pdo->query("SELECT * FROM gs_ordrer ORDER BY ordre_dato DESC")->fetchAll();

// Hent varelinjer til alle ordrer
$linjerStmt = $pdo->query("
    SELECT ol.ordre_id, ol.antal, ol.styk_pris, p.navn
    FROM gs_ordrelinjer ol
    JOIN gs_produkter p ON ol.produkt_id = p.produkt_id
");
$linjerPrOrdre = [];
foreach ($linjerStmt->fetchAll() as $linje) {
    $linjerPrOrdre[(int) $linje['ordre_id']][] = $linje;
}
?>
<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">
    <title>Admin – Ordrer</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav>
        <a href="admin.php">Produkter</a> |
        <a href="admin_ordrer.php">Ordrer</a> |
        <a href="index.php">Webshop</a> |
        <a href="admin_logout.php">Log ud</a>
    </nav>

    <h1>Ordrer</h1>
    <table border="1" cellpadding="6">
        <tr>
            <th>ID</th>
            <th>Kunde</th>
            <th>Varer</th>
            <th>Fragt</th>
            <th>Total</th>
            <th>Status</th>
        </tr>
        <?php foreach ($ordrer as $o): ?>
            <?php $id = (int) $o['ordre_id']; ?>
            <tr>
                <td>#<?= $id ?></td>
                <td>
                    <?= htmlspecialchars($o['kunde_navn']) ?><br>
                    <small><?= htmlspecialchars($o['kunde_email']) ?></small>
                </td>
                <td>
                    <?php if (!empty($linjerPrOrdre[$id])): ?>
                        <?php foreach ($linjerPrOrdre[$id] as $l): ?>
                            <?= (int) $l['antal'] ?>× <?= htmlspecialchars($l['navn']) ?> (<?= htmlspecialchars($l['styk_pris']) ?> kr.)<br>
                        <?php endforeach; ?>
                    <?php else: ?>
                        –
                    <?php endif; ?>
                </td>
                <td><?= htmlspecialchars($o['fragt_pris']) ?> kr.</td>
                <td><?= htmlspecialchars($o['total_pris']) ?> kr.</td>
                <td>
                    <form method="post">
                        <input type="hidden" name="ordre_id" value="<?= $id ?>">
                        <select name="status">
                            <?php foreach (['Modtaget', 'Pakkes', 'Afsendt', 'Annulleret'] as $s): ?>
                                <option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Gem</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>