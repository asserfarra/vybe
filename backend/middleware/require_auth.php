<?php
// PEPIJN

// dit bestand staat bovenaan elke pagina die je alleen mag zien als je ingelogd bent, dat is bijna elke pagina
// als je niet ingelogd bent word je doorgestuurd naar de loginpagina

/* 
sessie starten als die er nog niet is, zodat we $_SESSION kunnen gebruiken
session_start() moet altijd bovenaan staan, voor alle output naar de browser
anders krijg je een foutmelding omdat headers al verstuurd zijn 
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// als er geen user_id in de sessie zit ben je niet ingelogd
// de huidige pagina-url wordt meegestuurd zodat je na het inloggen teruggestuurd wordt
if (empty($_SESSION['user_id'])) {
    $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '/pages/feed');
    header("Location: /pages/login?redirect=$redirect");
    exit;
}
