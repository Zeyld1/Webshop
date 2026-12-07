// Burgermenu til mobil:
// Når man klikker på burger-knappen, åbnes eller lukkes menuen.

// Find burger-knappen og menuen på siden
const burger = document.querySelector('.burger');
const menu = document.querySelector('.menu');

// Fra start er menuen lukket. aria-expanded fortæller skærmlæsere, om menuen er åben.
burger.setAttribute('aria-expanded', 'false');

// Kører hver gang der klikkes på burger-knappen
burger.addEventListener('click', function () {
    // toggle tilføjer klassen "aaben", hvis den mangler, og fjerner den, hvis den er der.
    // Den giver true tilbage, hvis menuen nu er åben.
    const erAaben = menu.classList.toggle('aaben');

    // Opdater aria-expanded til "true" eller "false"
    burger.setAttribute('aria-expanded', erAaben);
});
