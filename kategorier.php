<?php
// Henter databaseforbindelsen ($pdo), så den er klar til resten af siden
require_once 'database.php';

// Henter topmenu, logo og start på sidens layout
require_once 'header.php';
?>

<!-- Hovedindholdet på kategorisiden -->
<main class="kategorier">
    <h1>Kategorier</h1>

    <!-- Grid med 4 store firkanter (Mus, Tastatur, Headset, Musemåtte) -->
    <div class="kategorier-grid">

        <!-- Hver firkant er et link (<a>), der sender kategori-ID'et med i URL'en til produkter.php -->
        <a href="produkter.php?kategori=1" class="kategori-boks">
            <img src="images/pro-x-superlight-2-mice-top-angle-white-gallery-1.png" alt="Mus">
            <span>Mus</span>
        </a>

        <a href="produkter.php?kategori=2" class="kategori-boks">
            <img src="images/g915_tkl.png" alt="Tastatur">
            <span>Tastatur</span>
        </a>

        <a href="produkter.php?kategori=3" class="kategori-boks">
            <img src="images/HyperX_Cloud_III_Red_66X0049_main_1_M1579107.png" alt="Headset">
            <span>Headset</span>
        </a>

        <a href="produkter.php?kategori=4" class="kategori-boks">
            <img src="images/SteelSeries QcK Heavy Large.png" alt="Musemåtte">
            <span>Musemåtte</span>
        </a>

    </div>
</main>

<?php
// Indsætter sidefoden (footer) og afslutter HTML-strukturen
require_once 'footer.php';
?>