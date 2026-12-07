<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>GearShop</title>

    <!-- Henter designet fra filen style.css -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- ===== HEADER: toppen af siden, som er ens på alle sider ===== -->
    <header class="header">

             "Shop" står i et <span>, så vi senere kan give det en anden farve med CSS -->
        <a class="logo" href="index.php">Gear<span>Shop</span></a>

        <!-- Burgermenu-knap, som skal bruges på mobil-->
        <button class="burger" type="button" aria-label="Åbn menu">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <!--  NAVIGATION: links til shoppens hovedsider  -->
        <nav class="menu">
            <ul>
                <li><a href="produkter.php">Produkter</a></li>
                <li><a href="produkter.php">Kategorier</a></li>
                <!-- ?tilbud=1 sender en værdi med i URL'en.
                     I produkter.php kan vi læse den med $_GET['tilbud'] og kun vise tilbud -->
                <li><a href="produkter.php?tilbud=1">Tilbud</a></li>
            </ul>
        </nav>

        <!-- ===== IKONER: søg, konto og kurv i højre side ===== -->
        <!-- Ikonet er en emoji. aria-hidden="true" gør, at skærmlæsere springer emojien over
             og kun læser teksten ved siden af -->
        <div class="ikoner">
            <a href="soeg.php"><span aria-hidden="true">🔍</span> Søg</a>
            <a href="konto.php"><span aria-hidden="true">👤</span> Konto</a>
            <a href="kurv.php"><span aria-hidden="true">🛒</span> Kurv</a>
        </div>

    </header>
