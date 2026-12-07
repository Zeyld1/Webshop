<?php
// Titlen der vises i browserens faneblad
$titel = 'GearShop – Gamingudstyr til dit budget';
include 'header.php';
?>

<main>

    <!-- HERO: den store velkomst øverst på forsiden -->
    <section class="hero">
        <h1>Find det rette <span>gamingudstyr</span> til dit budget</h1>
        <p>Mus, tastaturer, headsets og skærme. Filtrér efter pris, mærke og kategori.</p>
        <a class="knap" href="produkter.php">Se produkter</a>
        <a class="knap knap-sekundaer" href="produkter.php?tilbud=1">Se tilbud</a>
    </section>

    <!-- FORDELE: tre ting der skaber tryghed hos kunden -->
    <section class="fordele">
        <div class="fordel">
            <h2>Hurtig levering</h2>
            <p>1–3 hverdage</p>
        </div>
        <div class="fordel">
            <h2>30 dages returret</h2>
            <p>Handl trygt</p>
        </div>
        <div class="fordel">
            <h2>Sikker betaling</h2>
            <p>Kort og MobilePay</p>
        </div>
    </section>

</main>

<?php
// Henter footeren ind. Den lukker også </body> og </html>
include 'footer.php';
?>