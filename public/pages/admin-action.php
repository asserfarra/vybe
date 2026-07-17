<?php
// ASSER

// dit bestand is het toegangspunt voor alle admin-acties zoals bannen, rapporten afhandelen en posts goedkeuren
// alleen admins met een verified sessie kunnen hier bij, de beveiliging zit in de AdminController
require_once __DIR__ . "/../../backend/controllers/AdminController.php";
