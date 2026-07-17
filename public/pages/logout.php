<?php
// PEPIJN

// dit bestand verwerkt het uitloggen, de sessie wordt volledig gewist
// daarna gaat de gebruiker terug naar de startpagina

session_start();
session_unset(); // verwijder alle sessievariabelen
session_destroy(); // vernietig de sessie cookie op de server
header('Location: /');
exit;
