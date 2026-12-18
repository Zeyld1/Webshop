<?php
// Henter 'id' fra URL'en, eller sætter den til null, hvis den mangler
$vareId = $_GET['produkt_id'] ?? null;

if ($vareId !== null) {
echo "Du kigger på vare nr: " . htmlspecialchars($vareId);
} else {
echo "Ingen vare valgt.";
}
?>