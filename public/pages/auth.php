<?php
// PEPIJN

// dit bestand is het toegangspunt voor alle auth-acties zoals inloggen, registreren en wachtwoord resetten
// het laadt simpelweg de AuthController die de actie verwerkt op basis van de ?action= parameter
require_once __DIR__ . "/../../backend/controllers/AuthController.php";
