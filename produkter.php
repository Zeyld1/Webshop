<?php
// Er adressen produkter.php?tilbud=1? Så skal siden kun vise tilbud (true eller false)
$visTilbud = isset($_GET['tilbud']) && $_GET['tilbud'] === '1';

// Overskrift og titel afhænger af, hvilken side der vises
$overskrift = $visTilbud ? 'Tilbud' : 'Produkter';
$titel = $overskrift . ' – GearShop';

// Forbindelsen til databasen ($pdo). require_once stopper siden, hvis filen mangler,
// og sørger for, at filen kun indlæses én gang
require_once 'database.php';

// ===== HENT PRODUKTER FRA DATABASEN =====
// JOIN kobler hvert produkt sammen med sin kategori via kategori_id,
// så vi også får kategoriens navn med (som "kategori_navn").
// Vi bruger kun tabellerne gs_produkter og gs_kategorier.
$sql = "
    SELECT p.*, k.navn AS kategori_navn
    FROM gs_produkter p
    JOIN gs_kategorier k ON p.kategori_id = k.kategori_id
";

// På tilbudssiden: kun varer med rabatpris, og størst besparelse først (DESC).
// Teksten er skrevet af os selv. Brugerens input kommer aldrig ind i SQL'en
if ($visTilbud) {
    $sql .= " WHERE p.rabat_pris IS NOT NULL
              ORDER BY (p.pris - p.rabat_pris) DESC";
}

$stmt = $pdo->prepare($sql);
$stmt->execute();

// fetchAll() giver alle rækkerne som en liste (array) af produkter
$produkter = $stmt->fetchAll();

// Antal produkter til overskriften
$antal = count($produkter);

// Henter toppen af siden (head, header og menu)
include 'header.php';
?>

<main>

    <!-- Overskrift med antal varer, fx "Produkter (12 varer)" eller "Tilbud (4 varer)" -->
    <h1 class="side-titel"><?= $overskrift ?> (<?= $antal ?> varer)</h1>

    <?php if ($visTilbud): ?>
        <p class="side-tekst">Spar på gamingudstyr, så længe lager haves.</p>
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

                    <!-- Knappen afhænger af lageret. Knapperne virker ikke endnu -->
                    <?php if ($paaLager): ?>
                        <button class="knap" type="button">Læg i kurv</button>
                    <?php else: ?>
                        <button class="knap knap-sekundaer" type="button">Giv mig besked</button>
                    <?php endif; ?>
                </div>

            </article>

        <?php endforeach; ?>

    </div>

</main>

<?php
// Henter bunden af siden. Den lukker også </body> og </html>
include 'footer.php';
?>
