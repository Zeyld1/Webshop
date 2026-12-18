<?php
// Forbindelsen til databasen ($pdo). require_once stopper siden, hvis filen mangler,
// og sørger for, at filen kun indlæses én gang
require_once 'database.php';

// ===== 1. LÆS DE VALGTE FILTRE FRA ADRESSEN =====
// ?? betyder "brug værdien til højre, hvis den til venstre ikke findes".
// (array) sikrer, at vi altid får en liste, og array_values() nummererer den 0, 1, 2 …
$valgteKategorier = array_values((array) ($_GET['kategori'] ?? []));
$valgteMaerker    = array_values((array) ($_GET['maerke'] ?? []));
$min = $_GET['min'] ?? '';
$max = $_GET['max'] ?? '';
$visTilbud = ($_GET['tilbud'] ?? '') === '1';   // også når man klikker "Tilbud" i menuen
$kunLager  = ($_GET['lager'] ?? '') === '1';

// Overskrift og titel afhænger af, om det er tilbudssiden
$overskrift = $visTilbud ? 'Tilbud' : 'Produkter';
$titel = $overskrift . ' – GearShop';

// ===== 2. BYG WHERE-DELEN =====
// $betingelser er stykker af SQL, vi selv har skrevet, fx "p.lagerantal > 0".
// $parametre er brugerens værdier. De sendes for sig selv med execute(),
// så de aldrig bliver en del af selve SQL-teksten.
$betingelser = [];
$parametre = [];

// Kategorier: én placeholder pr. valgt kategori, fx IN (:kat0, :kat1)
if ($valgteKategorier) {
    $pladser = [];
    foreach ($valgteKategorier as $nr => $id) {
        $pladser[] = ":kat$nr";
        $parametre[":kat$nr"] = $id;
    }
    $betingelser[] = 'p.kategori_id IN (' . implode(', ', $pladser) . ')';
}

// Mærker: samme fremgangsmåde som kategorier
if ($valgteMaerker) {
    $pladser = [];
    foreach ($valgteMaerker as $nr => $maerke) {
        $pladser[] = ":maerke$nr";
        $parametre[":maerke$nr"] = $maerke;
    }
    $betingelser[] = 'p.maerke IN (' . implode(', ', $pladser) . ')';
}

// Pris: COALESCE tager den første værdi, der ikke er tom.
// Så bruges rabat_pris, hvis varen er på tilbud, ellers den normale pris.
// is_numeric tjekker, at der er skrevet et tal. Tomme felter springes over
if (is_numeric($min)) {
    $betingelser[] = 'COALESCE(p.rabat_pris, p.pris) >= :min';
    $parametre[':min'] = $min;
}
if (is_numeric($max)) {
    $betingelser[] = 'COALESCE(p.rabat_pris, p.pris) <= :max';
    $parametre[':max'] = $max;
}

if ($visTilbud) {
    $betingelser[] = 'p.rabat_pris IS NOT NULL';
}
if ($kunLager) {
    $betingelser[] = 'p.lagerantal > 0';
}

// ===== 3. HENT PRODUKTER FRA DATABASEN =====
// Henter alle produkter sammen med navnet på deres kategori:
// SELECT p.*                       = hent alle kolonner fra produkt-tabellen
// k.navn AS kategori_navn          = hent kategoriens navn og kald det "kategori_navn"
// FROM gs_produkter p              = hent fra produkt-tabellen ("p" er en forkortelse)
// JOIN gs_kategorier k             = sæt kategori-tabellen på ("k" er en forkortelse)
// ON p.kategori_id = k.kategori_id = par hvert produkt med den kategori, der har samme nummer
$sql = "
    SELECT p.*, k.navn AS kategori_navn
    FROM gs_produkter p
    JOIN gs_kategorier k ON p.kategori_id = k.kategori_id
";

// Sæt betingelserne sammen med AND, fx "WHERE p.maerke IN (:maerke0) AND p.lagerantal > 0"
if ($betingelser) {
    $sql .= ' WHERE ' . implode(' AND ', $betingelser);
}

// Tilbud sorteres med størst besparelse først (DESC)
if ($visTilbud) {
    $sql .= ' ORDER BY (p.pris - p.rabat_pris) DESC';
}

$stmt = $pdo->prepare($sql);
$stmt->execute($parametre);   // her sættes brugerens værdier ind på placeholdernes plads

// fetchAll() giver alle rækkerne som en liste (array) af produkter
$produkter = $stmt->fetchAll();
$antal = count($produkter);

// ===== 4. HENT VALGMULIGHEDER TIL FILTERBOKSEN =====
// Alle kategorier med antal varer. LEFT JOIN tager også kategorier uden varer med (antal 0)
$stmt = $pdo->prepare("
    SELECT k.kategori_id, k.navn, COUNT(p.kategori_id) AS antal
    FROM gs_kategorier k
    LEFT JOIN gs_produkter p ON p.kategori_id = k.kategori_id
    GROUP BY k.kategori_id, k.navn
    ORDER BY k.navn
");
$stmt->execute();
$kategorier = $stmt->fetchAll();

// Alle mærker med antal varer. GROUP BY giver hvert mærke én gang (ligesom DISTINCT)
$stmt = $pdo->prepare("
    SELECT maerke, COUNT(*) AS antal
    FROM gs_produkter
    GROUP BY maerke
    ORDER BY maerke
");
$stmt->execute();
$maerker = $stmt->fetchAll();

// Henter toppen af siden (head, header og menu)
include 'header.php';
?>

<main>

    <!-- Overskrift med antal varer, fx "Produkter (12 varer)" eller "Tilbud (4 varer)" -->
    <h1 class="side-titel"><?= $overskrift ?> (<?= $antal ?> varer)</h1>

    <?php if ($visTilbud): ?>
        <p class="side-tekst">Spar på gamingudstyr, så længe lager haves.</p>
    <?php endif; ?>

    <!-- To kolonner: filtre til venstre, produkter til højre -->
    <div class="produkt-side">

        <!-- ===== FILTERBOKS ===== -->
        <aside class="filtre">
            <div class="filtre-top">
                <h2>Filtre</h2>
                <a href="produkter.php">Nulstil</a>
            </div>

            <!-- method="get" sætter valgene i adressen, fx produkter.php?maerke[]=Razer&lager=1.
                 onchange: når et felt i formen ændres, sendes formen med det samme.
                 Det virker for alle felter, fordi ændringen "bobler" op fra feltet til formen -->
            <form method="get" action="produkter.php" onchange="this.submit()">

                <fieldset>
                    <legend>Kategorier</legend>
                    <?php foreach ($kategorier as $k): ?>
                        <label>
                            <!-- name="kategori[]": [] gør, at PHP får alle afkrydsede som en liste.
                                 in_array tjekker, om kategorien var valgt, så den forbliver afkrydset -->
                            <input type="checkbox" name="kategori[]" value="<?= $k['kategori_id'] ?>"
                                <?= in_array($k['kategori_id'], $valgteKategorier) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($k['navn']) ?>
                            <span class="filter-antal">(<?= $k['antal'] ?>)</span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset>
                    <legend>Mærker</legend>
                    <?php foreach ($maerker as $m): ?>
                        <label>
                            <input type="checkbox" name="maerke[]" value="<?= htmlspecialchars($m['maerke']) ?>"
                                <?= in_array($m['maerke'], $valgteMaerker) ? 'checked' : '' ?>>
                            <?= htmlspecialchars($m['maerke']) ?>
                            <span class="filter-antal">(<?= $m['antal'] ?>)</span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset>
                    <legend>Pris</legend>
                    <div class="pris-felter">
                        <!-- value="..." viser den pris, brugeren skrev sidst.
                             Prisen sendes, når man trykker Enter eller klikker væk fra feltet -->
                        <label>Fra
                            <input type="number" name="min" min="0" placeholder="0" value="<?= htmlspecialchars($min) ?>">
                        </label>
                        <label>Til
                            <input type="number" name="max" min="0" placeholder="5000" value="<?= htmlspecialchars($max) ?>">
                        </label>
                    </div>
                </fieldset>

                <fieldset>
                    <legend>Andet</legend>
                    <label>
                        <input type="checkbox" name="tilbud" value="1" <?= $visTilbud ? 'checked' : '' ?>>
                        Kun tilbud
                    </label>
                    <label>
                        <input type="checkbox" name="lager" value="1" <?= $kunLager ? 'checked' : '' ?>>
                        På lager
                    </label>
                </fieldset>
            </form>
        </aside>

        <!-- ===== PRODUKTER ===== -->
        <div>
            <?php if ($antal === 0): ?>
                <p class="ingen-produkter">Ingen produkter passer til dine filtre.</p>
            <?php endif; ?>

            <!-- Alle produktkort står i et grid -->
            <div class="produkt-grid">

                <!-- foreach gentager koden herunder én gang for hvert produkt.
                     $p er det produkt, vi er nået til -->
                <?php foreach ($produkter as $p): ?>

                    <?php
                    // Er varen på lager? (true eller false)
                    $paaLager = $p['lagerantal'] > 0;

                    // Har varen en tilbudspris? Feltet er tomt (NULL), hvis der ikke er tilbud
                    $erTilbud = !empty($p['rabat_pris']);

                    // Regn besparelsen ud i kroner og i procent af den normale pris
                    if ($erTilbud) {
                        $spar = $p['pris'] - $p['rabat_pris'];
                        $procent = round($spar / $p['pris'] * 100);
                    }
                    ?>
                    <a href="vare.php?id=<?= (int) $p['produkt_id'] ?>">
                    <article class="produkt">

                        <!-- Billedet øverst på en mørk baggrund.
                             htmlspecialchars() gør tekst fra databasen sikker at vise i HTML -->
                        <div class="produkt-billede">
                            <img src="<?= htmlspecialchars($p['billede_sti']) ?>" alt="<?= htmlspecialchars($p['navn']) ?>">

                            <!-- Lille mærke med rabatten i procent, kun hvis varen er på tilbud -->
                            <?php if ($erTilbud): ?>
                                <span class="tilbud-maerke">−<?= $procent ?> %</span>
                            <?php endif; ?>
                        </div>

                        <div class="produkt-info">
                            <!-- Mærket står med små versaler over navnet (styres i CSS) -->
                            <p class="produkt-maerke"><?= htmlspecialchars($p['maerke']) ?></p>

                            <h2 class="produkt-navn"><?= htmlspecialchars($p['navn']) ?></h2>
                            
                            <!-- Lagerstatus: forskellig tekst og klasse afhængigt af lageret -->
                            <?php if ($paaLager): ?>
                                <p class="lager lager-ja">På lager</p>
                            <?php else: ?>
                                <p class="lager lager-nej">Ikke på lager</p>
                            <?php endif; ?>

                            <!-- Pris. number_format() laver 1099 om til "1.099" -->
                            <p class="produkt-pris">
                                <?php if ($erTilbud): ?>
                                    <!-- Tilbudsprisen står stort, og den normale pris er gennemstreget (<s>) -->
                                    <span class="pris"><?= htmlspecialchars(number_format($p['rabat_pris'], 0, ',', '.')) ?> kr.</span>
                                    <s class="foer-pris"><?= htmlspecialchars(number_format($p['pris'], 0, ',', '.')) ?> kr.</s>
                                <?php else: ?>
                                    <span class="pris"><?= htmlspecialchars(number_format($p['pris'], 0, ',', '.')) ?> kr.</span>
                                <?php endif; ?>
                            </p>

                            <!-- Besparelsen i kroner, kun hvis varen er på tilbud -->
                            <?php if ($erTilbud): ?>
                                <p class="spar">Du sparer <?= number_format($spar, 0, ',', '.') ?> kr.</p>
                            <?php endif; ?>

                            <?php if ($paaLager): ?>
                                <form method="post" action="kurv.php" class="laeg-i-kurv-form">
                                    <input type="hidden" name="handling" value="laeg_i_kurv">
                                    <input type="hidden" name="produkt_id" value="<?= (int) $p['produkt_id'] ?>">
                                    <input type="number" name="antal" value="1" min="1" max="<?= (int) $p['lagerantal'] ?>" aria-label="Antal" class="kurv-antal-input">
                                    <button class="knap" type="submit">Læg i kurv</button>
                                </form>
                            <?php else: ?>
                                <button class="knap knap-sekundaer" type="button">Giv mig besked</button>
                            <?php endif; ?>
                        </div>

                    </article>
                            </a>

                <?php endforeach; ?>

            </div>
        </div>

    </div>

</main>

<?php
// Henter bunden af siden. Den lukker også </body> og </html>
include 'footer.php';
?>
