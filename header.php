<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">

    <!-- Gør siden responsiv, så den tilpasser sig mobil, tablet og computer -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>GearShop</title>

    <!-- Henter designet fra filen style.css -->
    <!-- Henter skrifttypen Inter fra Google Fonts (normal, halvfed og fed) -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap">

    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!--  HEADER: toppen af siden, som er ens på alle sider  -->
    <header class="header">

        <!-- "Shop" står i et <span>, så vi senere kan give det en anden farve med CSS -->
        <a class="logo" href="index.php">Gear<span>Shop</span></a>

        <!-- Burgermenu-knap, som skal bruges på mobil -->
        <button class="burger" type="button" aria-label="Åbn menu">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <!-- NAVIGATION: links til shoppens hovedsider -->
        <nav class="menu">
            <ul>
                <li><a href="produkter.php">Produkter</a></li>
                <li><a href="kategorier.php">Kategorier</a></li>
                <li><a href="produkter.php?tilbud=1">Tilbud</a></li>
            </ul>
        </nav>

        <!-- Ikoner: søg, konto og kurv. Ikonerne er SVG-tegninger lavet med kode-->
        <div class="ikoner">

            <!-- Søg: fører til søgefeltet på produktsiden -->
            <a href="produkter.php#soeg">
                <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="M20 20l-3.5-3.5"></path>
                </svg>
                Søg
            </a>

            <!-- Konto -->
            <a href="konto.php">
                <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="8" r="4"></circle>
                    <path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"></path>
                </svg>
                Konto
            </a>

            <!-- Kurv -->
            <a href="kurv.php">
                <svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M3 4h2l2.5 11h11L21 8H6.5"></path>
                    <circle cx="9" cy="20" r="1.5"></circle>
                    <circle cx="18" cy="20" r="1.5"></circle>
                </svg>
                Kurv
            </a>
        </div>

    </header>

    <!-- JavaScript til burgermenuen. defer = køres først, når hele siden er indlæst -->
    <script src="menu.js" defer></script>