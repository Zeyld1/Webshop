<?php
session_start();

require_once 'database.php';

// Sørger for, at $_SESSION['kurv'] altid findes som et array
if (!isset($_SESSION['kurv']) || !is_array($_SESSION['kurv'])) {
    $_SESSION['kurv'] = [];
}

// Håndtérer brugerens handlinger via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $handling = $_POST['handling'] ?? '';

    // Lægger vare i kurven (eller læg ekstra stk. til)
    if ($handling === 'laeg_i_kurv') {
        $produktId = (int) ($_POST['produkt_id'] ?? 0);
        $antal     = (int) ($_POST['antal'] ?? 1);

        if ($produktId > 0 && $antal > 0) {
            // Henter varens lagerantal fra databasen med prepared statement
            $stmt = $pdo->prepare("SELECT lagerantal FROM gs_produkter WHERE produkt_id = :id");
            $stmt->execute([':id' => $produktId]);
            $vare = $stmt->fetch();

            if ($vare) {
                $maxLager   = (int) $vare['lagerantal'];
                $nuvaerende = (int) ($_SESSION['kurv'][$produktId] ?? 0);
                $nytAntal   = min($nuvaerende + $antal, $maxLager);

                if ($nytAntal > 0) {
                    $_SESSION['kurv'][$produktId] = $nytAntal;
                }
            }
        }
    }

    // Opdaterer antal for en vare i kurven
    if ($handling === 'opdater_antal') {
        $produktId = (int) ($_POST['produkt_id'] ?? 0);
        $nytAntal  = (int) ($_POST['antal'] ?? 0);

        if ($produktId > 0) {
            if ($nytAntal <= 0) {
                unset($_SESSION['kurv'][$produktId]);
            } else {
                $stmt = $pdo->prepare("SELECT lagerantal FROM gs_produkter WHERE produkt_id = :id");
                $stmt->execute([':id' => $produktId]);
                $vare = $stmt->fetch();

                if ($vare) {
                    $maxLager = (int) $vare['lagerantal'];
                    if ($maxLager <= 0) {
                        unset($_SESSION['kurv'][$produktId]);
                    } else {
                        $_SESSION['kurv'][$produktId] = min($nytAntal, $maxLager);
                    }
                }
            }
        }
    }

    // Fjerner vare helt fra kurven
    if ($handling === 'fjern_vare') {
        $produktId = (int) ($_POST['produkt_id'] ?? 0);
        if ($produktId > 0) {
            unset($_SESSION['kurv'][$produktId]);
        }
    }

    // Post/Redirect/Get: Undgår at F5/opdater sender formularen igen
    header('Location: kurv.php');
    exit;
}
<?php
// --- TRIN 3: Hent varer fra databasen og beregn priser, rabat og fragt ---
$kurvVarer    = [];
$subtotal     = 0.0;
$totalVaegtGr = 0;

if (!empty($_SESSION['kurv'])) {
    $ids = array_map('intval', array_keys($_SESSION['kurv']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("
        SELECT produkt_id, navn, maerke, pris, rabat_pris, vaegt_gram, lagerantal, billede_sti
        FROM gs_produkter
        WHERE produkt_id IN ($placeholders)
    ");
    $stmt->execute($ids);
    $dbVarer = $stmt->fetchAll();

    foreach ($dbVarer as $vare) {
        $id    = (int) $vare['produkt_id'];
        $antal = (int) ($_SESSION['kurv'][$id] ?? 0);

        // Sikrer at vi aldrig regner med mere end der er på lager
        $maxLager = (int) $vare['lagerantal'];
        if ($antal <= 0 || $maxLager <= 0) {
            unset($_SESSION['kurv'][$id]);
            continue;
        }
        if ($antal > $maxLager) {
            $antal = $maxLager;
            $_SESSION['kurv'][$id] = $antal;
        }

        // Brug rabat_pris hvis den findes og er højere end 0, ellers normal pris
        $harTilbud  = ($vare['rabat_pris'] !== null && (float) $vare['rabat_pris'] > 0 && (float) $vare['rabat_pris'] < (float) $vare['pris']);
        $stykPris   = $harTilbud ? (float) $vare['rabat_pris'] : (float) $vare['pris'];
        $linjePris  = $stykPris * $antal;
        $linjeVaegt = (int) $vare['vaegt_gram'] * $antal;

        $subtotal     += $linjePris;
        $totalVaegtGr += $linjeVaegt;

        $kurvVarer[] = [
            'produkt_id'  => $id,
            'navn'        => $vare['navn'],
            'maerke'      => $vare['maerke'],
            'billede_sti' => $vare['billede_sti'],
            'lagerantal'  => $maxLager,
            'antal'       => $antal,
            'normal_pris' => (float) $vare['pris'],
            'styk_pris'   => $stykPris,
            'har_tilbud'  => $harTilbud,
            'linje_pris'  => $linjePris,
            'linje_vaegt' => $linjeVaegt,
        ];
    }
}

// Automatisk rabatregel: 10 % rabat ved køb for 2.000 kr. eller mere
$rabatGraense = 2000.0;
$rabatProcent = 0.10;
$rabatBeloeb   = ($subtotal >= $rabatGraense) ? round($subtotal * $rabatProcent, 2) : 0.0;
$prisEfterRabat = max(0.0, $subtotal - $rabatBeloeb);

// Vægtbaseret fragt (kun hvis der er varer i kurven)
if (empty($kurvVarer)) {
    $fragtPris = 0.0;
} elseif ($totalVaegtGr <= 1000) {
    $fragtPris = 39.0;
} elseif ($totalVaegtGr <= 3000) {
    $fragtPris = 59.0;
} else {
    $fragtPris = 79.0;
}

$totalPris = $prisEfterRabat + $fragtPris;

// Hjælpefunktion til pæn dansk prisformatering
function formatKr(float $beloeb): string {
    return number_format($beloeb, 2, ',', '.') . ' kr.';
}

$pageTitle = "Indkøbskurv – GearShop";
?>
<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require_once 'header.php'; ?>

    <main class="kurv-side">
        <h1>Din indkøbskurv</h1>

        <?php if (empty($kurvVarer)): ?>
            <div class="kurv-tom">
                <p>Din indkøbskurv er tom i øjeblikket.</p>
                <a href="produkter.php" class="kurv-btn kurv-btn-primaer">Fortsæt med at handle</a>
            </div>
        <?php else: ?>
            <div class="kurv-layout">
                <section class="kurv-varer" aria-label="Varer i kurven">
                    <table class="kurv-tabel">
                        <thead>
                            <tr>
                                <th>Vare</th>
                                <th>Pris</th>
                                <th>Antal</th>
                                <th>Total</th>
                                <th>Fjern</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($kurvVarer as $v): ?>
                                <tr>
                                    <td class="kurv-vare-info">
                                        <img src="<?= htmlspecialchars($v['billede_sti']) ?>" alt="<?= htmlspecialchars($v['navn']) ?>" class="kurv-billede">
                                        <div>
                                            <strong><?= htmlspecialchars($v['navn']) ?></strong><br>
                                            <span class="kurv-meta"><?= htmlspecialchars($v['maerke']) ?> · <?= (int) $v['linje_vaegt'] ?> g</span>
                                        </div>
                                    </td>
                                    <td>
                                        <?= formatKr($v['styk_pris']) ?>
                                        <?php if ($v['har_tilbud']): ?>
                                            <br><span class="kurv-foerpris"><?= formatKr($v['normal_pris']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="post" action="kurv.php" class="kurv-antal-form">
                                            <input type="hidden" name="handling" value="opdater_antal">
                                            <input type="hidden" name="produkt_id" value="<?= (int) $v['produkt_id'] ?>">
                                            <input type="number" name="antal" min="0" max="<?= (int) $v['lagerantal'] ?>" value="<?= (int) $v['antal'] ?>" class="kurv-antal-input" aria-label="Antal for <?= htmlspecialchars($v['navn']) ?>">
                                            <button type="submit" class="kurv-btn kurv-btn-sekundaer">Opdater</button>
                                        </form>
                                    </td>
                                    <td><strong><?= formatKr($v['linje_pris']) ?></strong></td>
                                    <td>
                                        <form method="post" action="kurv.php">
                                            <input type="hidden" name="handling" value="fjern_vare">
                                            <input type="hidden" name="produkt_id" value="<?= (int) $v['produkt_id'] ?>">
                                            <button type="submit" class="kurv-btn kurv-btn-slet">Fjern</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="kurv-handlinger-bund">
                        <a href="produkter.php" class="kurv-btn kurv-btn-sekundaer">&larr; Fortsæt med at handle</a>
                    </div>
                </section>

                <aside class="kurv-oversigt" aria-label="Prisoversigt og bestilling">
                    <h2>Ordreoversigt</h2>

                    <div class="kurv-linje">
                        <span>Subtotal</span>
                        <span><?= formatKr($subtotal) ?></span>
                    </div>
                    <div class="kurv-linje">
                        <span>Rabat (10 % ved 2.000 kr.+)</span>
                        <span>-<?= formatKr($rabatBeloeb) ?></span>
                    </div>
                    <div class="kurv-linje">
                        <span>Fragt (samlet vægt: <?= (int) $totalVaegtGr ?> g)</span>
                        <span><?= formatKr($fragtPris) ?></span>
                    </div>
                    <div class="kurv-linje kurv-total">
                        <span>Total (inkl. moms)</span>
                        <span><?= formatKr($totalPris) ?></span>
                    </div>

                    <form method="post" action="ordre_bekraeftelse.php" class="kurv-bestil-form">
                        <h3>Dine oplysninger</h3>

                        <label for="kunde_navn">Fulde navn</label>
                        <input type="text" id="kunde_navn" name="kunde_navn" required placeholder="f.eks. Mette Jensen">

                        <label for="kunde_email">E-mail</label>
                        <input type="email" id="kunde_email" name="kunde_email" required placeholder="mette@eksempel.dk">

                        <label for="adresse">Adresse</label>
                        <input type="text" id="adresse" name="adresse" required placeholder="Vejnavn 12">

                        <label for="postnr_by">Postnr. og by</label>
                        <input type="text" id="postnr_by" name="postnr_by" required placeholder="7100 Vejle">

                        <button type="submit" class="kurv-btn kurv-btn-primaer kurv-btn-fuld">Gå til bestilling</button>
                    </form>
                </aside>
            </div>
        <?php endif; ?>
    </main>

    <?php require_once 'footer.php'; ?>
</body>
</html>