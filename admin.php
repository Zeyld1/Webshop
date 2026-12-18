ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

<?php
session_start();
require_once 'database.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}

// Opret nyt produkt
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['handling'] ?? '') === 'opret') {
    $rabatRaw = trim($_POST['rabat_pris'] ?? '');
    $rabatPris = ($rabatRaw === '' || !is_numeric($rabatRaw)) ? null : (float) $rabatRaw;

    $stmt = $pdo->prepare("
        INSERT INTO gs_produkter (kategori_id, navn, maerke, pris, rabat_pris, vaegt_gram, lagerantal, billede_sti)
        VALUES (:kat, :navn, :maerke, :pris, :rabat, :vaegt, :lager, :billede)
    ");
    $stmt->execute([
        ':kat'     => (int) $_POST['kategori_id'],
        ':navn'    => $_POST['navn'],
        ':maerke'  => $_POST['maerke'],
        ':pris'    => (float) $_POST['pris'],
        ':rabat'   => $rabatPris,
        ':vaegt'   => (int) $_POST['vaegt_gram'],
        ':lager'   => (int) $_POST['lagerantal'],
        ':billede' => $_POST['billede_sti'] ?: 'images/placeholder.png',
    ]);
    header('Location: admin.php');
    exit;
}

// Opdater pris, rabat og lager på et eksisterende produkt
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['handling'] ?? '') === 'opdater') {
    $rabatRaw = trim($_POST['rabat_pris'] ?? '');
    $rabatPris = ($rabatRaw === '' || !is_numeric($rabatRaw)) ? null : (float) $rabatRaw;

    $stmt = $pdo->prepare("
        UPDATE gs_produkter
        SET pris = :pris, rabat_pris = :rabat, lagerantal = :lager
        WHERE produkt_id = :id
    ");
    $stmt->execute([
        ':pris'  => (float) $_POST['pris'],
        ':rabat' => $rabatPris,
        ':lager' => max(0, (int) $_POST['lagerantal']),
        ':id'    => (int) $_POST['produkt_id'],
    ]);
    header('Location: admin.php');
    exit;
}

// Slet produkt
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['handling'] ?? '') === 'slet') {
    $stmt = $pdo->prepare("DELETE FROM gs_produkter WHERE produkt_id = :id");
    $stmt->execute([':id' => (int) $_POST['produkt_id']]);
    header('Location: admin.php');
    exit;
}

$kategorier = $pdo->query("SELECT kategori_id, navn FROM gs_kategorier ORDER BY navn")->fetchAll();
$produkter = $pdo->query("SELECT * FROM gs_produkter ORDER BY produkt_id DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">
    <title>Admin – Produkter</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <nav>
        <a href="admin.php">Produkter</a> |
        <a href="admin_ordrer.php">Ordrer</a> |
        <a href="index.php">Webshop</a> |
        <a href="admin_logout.php">Log ud</a>
    </nav>

    <h1>Opret produkt</h1>
    <form method="post">
        <input type="hidden" name="handling" value="opret">
        <select name="kategori_id">
            <?php foreach ($kategorier as $k): ?>
                <option value="<?= (int) $k['kategori_id'] ?>"><?= htmlspecialchars($k['navn']) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="navn" placeholder="Navn" required>
        <input type="text" name="maerke" placeholder="Mærke" required>
        <input type="number" step="0.01" name="pris" placeholder="Pris" required>
        <input type="number" step="0.01" name="rabat_pris" placeholder="Tilbudspris (valgfri)">
        <input type="number" name="vaegt_gram" placeholder="Vægt (g)" required>
        <input type="number" name="lagerantal" placeholder="Lager" required>
        <input type="text" name="billede_sti" placeholder="images/fil.png">
        <button type="submit">Gem</button>
    </form>

    <h2>Produkter</h2>
    <table border="1" cellpadding="6">
        <tr>
            <th>Navn</th>
            <th>Pris</th>
            <th>Tilbudspris</th>
            <th>Lager</th>
            <th>Gem</th>
            <th>Slet</th>
        </tr>
        <?php foreach ($produkter as $p): ?>
            <tr>
                <td><?= htmlspecialchars($p['navn']) ?></td>
                <td>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="handling" value="opdater">
                        <input type="hidden" name="produkt_id" value="<?= (int) $p['produkt_id'] ?>">
                        <input type="number" step="0.01" name="pris" value="<?= htmlspecialchars((string) $p['pris']) ?>" style="width:90px;">
                </td>
                <td>
                        <input type="number" step="0.01" name="rabat_pris" value="<?= htmlspecialchars((string) ($p['rabat_pris'] ?? '')) ?>" style="width:90px;">
                </td>
                <td>
                        <input type="number" name="lagerantal" value="<?= (int) $p['lagerantal'] ?>" style="width:70px;">
                </td>
                <td>
                        <button type="submit">Gem</button>
                    </form>
                </td>
                <td>
                    <form method="post">
                        <input type="hidden" name="handling" value="slet">
                        <input type="hidden" name="produkt_id" value="<?= (int) $p['produkt_id'] ?>">
                        <button type="submit">Slet</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>