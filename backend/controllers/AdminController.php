<?php
// ASSER

// dit bestand is de controller voor alle admin acties, het handelt alle requests af die binnenkomen op /pages/admin.php

/* 
uitleg van session_start() staat in index.php, maar hieronder nog een uitleg van wat er gebeurt:

start van de sessiecontrole om te kijken of er al een sessie actief is voor de gebruiker, 
als er nog geen sessie is gestart dan wordt er een nieuwe sessie gestart zodat we sessievariabelen kunnen gebruiken
session_start moet altijd bovenaan het script staan voordat er enige output naar de browser wordt gestuurd, anders krijg je een foutmelding
deze functie controleert of er al een sessie cookie is in de inkomende request, 
als dat zo is dan laadt het de bijbehorende sessie data van de server en maakt deze beschikbaar in de $_SESSION 
superglobale array, als er nog geen sessie cookie is dan maakt het een nieuwe sessie aan en stuurt een nieuw sessie cookie terug naar de client 

naar: w3schools.com 
*/

if (session_status() === PHP_SESSION_NONE) session_start(); // start van de sessiecontrole om te kijken of er al een sessie actief is voor de gebruiker, als er nog geen sessie is gestart dan wordt er een nieuwe sessie gestart zodat we sessievariabelen kunnen gebruiken session_start moet altijd bovenaan het script staan voordat er enige output naar de browser wordt gestuurd, anders krijg je een foutmelding deze functie controleert of er al een sessie cookie is in de inkomende request, als dat zo is dan laadt het de bijbehorende sessie data van de server en maakt deze beschikbaar in de $_SESSION superglobale array, als er nog geen sessie cookie is dan maakt het een nieuwe sessie aan en stuurt een nieuw sessie cookie terug naar de client

// hier laden we alle benodigde bestanden in voor database verbinding, modellen, helper functies en middleware
require_once __DIR__ . '/../config/database.php'; // hier laden we alle benodigde bestanden in voor database verbinding, modellen, helper functies en middleware
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Models.php';
require_once __DIR__ . '/../utils/helpers.php';
require_once __DIR__ . '/../middleware/require_admin.php'; // 3-lagen beveiliging

$db = Database::getConnection(); // haal de actieve database verbinding op via de statische methode van de database klasse uit config/database.php
$userModel = new User($db); // maak een nieuwe instantie aan van de user klasse en geef de database verbinding mee
$postModel = new Post($db); // maak een nieuwe instantie aan van de user klasse en geef de database verbinding mee
$action = $_GET['action'] ?? $_POST['action'] ?? ''; // maak een nieuwe instantie aan van de user klasse en geef de database verbinding mee

// controleer of de admin wil uitloggen en of dit verzoek via de post methode is verstuurd
if ($action === 'logout_admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); // verifieer het csrf token om cross site request forgery aanvallen tegen te gaan
    unset($_SESSION['admin_verified']); // verwijder de specifieke admin verificatie variabele uit de lopende sessie van de gebruiker
    header('Location: /pages/feed.php'); // stuur de gebruiker via een header herleiding terug naar de algemene feed pagina
    exit; // stop de verdere uitvoering van het script direct na het instellen van de redirect
}

// controleer of de actie het bannen van een gebruiker is en of het een post verzoek betreft
if ($action === 'ban' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify(); // valideer het meegestuurde csrf token om er zeker van te zijn dat het verzoek legitiem is
    $target_id = (int) ($_POST['user_id'] ?? 0); // haal het id op van de gebruiker die geband moet worden en zet dit om naar een integer
    $banned    = (int) ($_POST['banned']  ?? 1);  // bepaal of de gebruiker geband of ontband moet worden en zet dit om naar een integer getal

    // haal de gegevens van de doelgebruiker op uit de database met behulp van het user model
    $target = $userModel->findById($target_id); // haal de gegevens van de doelgebruiker op uit de database met behulp van het user model

    // als de doelgebruiker bestaat en deze gebruiker heeft administrator rechten mag dit niet
    if ($target && $target['is_admin']) {
        // stuur een json foutmelding terug met code 403 omdat admins elkaar niet mogen bannen
        json_response(['error' => 'cannot_ban_admin'], 403); // stuur een json foutmelding terug met code 403 omdat admins elkaar niet mogen bannen
    }

    // voer de ban of unban functie uit op het user model op basis van de waarde van de variabele
    $banned ? $userModel->ban($target_id) : $userModel->unban($target_id); // voer de ban of unban functie uit op het user model op basis van de waarde van de variabele
    // geef een succesvolle json reactie terug met daarin de nieuwe ban status als boolean waarde
    json_response(['ok' => true, 'banned' => (bool) $banned]); // geef een succesvolle json reactie terug met daarin de nieuwe ban status als boolean waarde
}

// controleer of de actie het verwijderen van een post is en of het verzoek via post binnenkomt
if ($action === 'delete_post' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // voer de csrf check uit om te controleren of het verzoek wel uit het juiste formulier komt
    csrf_verify(); // voer de csrf check uit om te controleren of het verzoek wel uit het juiste formulier komt
    // haal het id op van de post die weg moet en converteer de waarde direct naar een integer
    $post_id = (int) ($_POST['post_id'] ?? 0); // haal het id op van de post die weg moet en converteer de waarde direct naar een integer
    // bereid de sql delete query voor en voer deze meteen uit met het opgegeven post id
    $db->prepare('DELETE FROM posts WHERE id = ?')->execute([$post_id]); // bereid de sql delete query voor en voer deze meteen uit met het opgegeven post id
    // stuur een json status terug waarin staat dat het verwijderen van de post is gelukt
    json_response(['ok' => true]); // stuur een json status terug waarin staat dat het verwijderen van de post is gelukt
}

// controleer of de actie gaat over het afhandelen van een rapport en of het een post is
if ($action === 'handle_report' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // controleer het csrf token voor de veiligheid van deze administratieve actie
    csrf_verify(); // controleer het csrf token voor de veiligheid van deze administratieve actie
    // haal het id op van het rapport dat verwerkt moet worden en maak er een integer van
    $report_id = (int) ($_POST['report_id'] ?? 0); // haal het id op van het rapport dat verwerkt moet worden en maak er een integer van
    // haal het oordeel op uit de post data en zet dit standaard naar een lege string
    $verdict   = $_POST['verdict'] ?? ''; // 'dismissed' | 'resolved' haal het oordeel op uit de post data en zet dit standaard naar een lege string

    // controleer of het ingevulde oordeel wel overeenkomt met de toegestane opties in de array
    if (!in_array($verdict, ['dismissed', 'resolved'])) {
        // stuur een foutmelding met code 400 terug als het oordeel niet geldig of onbekend is
        json_response(['error' => 'invalid_verdict'], 400); // stuur een foutmelding met code 400 terug als het oordeel niet geldig of onbekend is
    }

    // bereid een update query voor om de status van het rapport aan te passen en voer deze uit
    $db->prepare('UPDATE reports SET status = ? WHERE id = ?')->execute([$verdict, $report_id]); // bereid een update query voor om de status van het rapport aan te passen en voer deze uit
    // geef een json antwoord terug aan de client dat het rapport succesvol is bijgewerkt
    json_response(['ok' => true]); // geef een json antwoord terug aan de client dat het rapport succesvol is bijgewerkt
}

// controleer of de actie het ophalen van statistieken is en of het een get verzoek betreft
if ($action === 'stats' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    // voer een query uit om het totale aantal geregistreerde gebruikers in de database te tellen
    $stmt = $db->query('SELECT COUNT(*) FROM users'); // voer een query uit om het totale aantal geregistreerde gebruikers in de database te tellen
    // haal de getelde waarde op uit de database kolom en converteer deze naar een integer getal
    $total_users = (int) $stmt->fetchColumn(); // haal de getelde waarde op uit de database kolom en converteer deze naar een integer getal

    // voer een query uit om alle nieuwe gebruikers van de afgelopen zeven dagen op te tellen
    $stmt = $db->query('SELECT COUNT(*) FROM users WHERE DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)'); // voer een query uit om alle nieuwe gebruikers van de afgelopen zeven dagen op te tellen
    // haal het getal van de nieuwe gebruikers van deze week op en maak er een integer van
    $new_users_week = (int) $stmt->fetchColumn(); // haal het getal van de nieuwe gebruikers van deze week op en maak er een integer van

    // voer een query uit om de unieke actieve gebruikers van vandaag te tellen op basis van hun posts
    $stmt = $db->query('SELECT COUNT(DISTINCT user_id) FROM posts WHERE DATE(created_at) = CURDATE()'); // voer een query uit om de unieke actieve gebruikers van vandaag te tellen op basis van hun posts
    // sla het aantal dagelijkse actieve gebruikers op als een integer in de variabele dau
    $dau = (int) $stmt->fetchColumn(); // sla het aantal dagelijkse actieve gebruikers op als een integer in de variabele dau

    // voer een query uit om het totale aantal posts dat ooit is geplaatst te tellen
    $stmt = $db->query('SELECT COUNT(*) FROM posts'); // voer een query uit om het totale aantal posts dat ooit is geplaatst te tellen
    // haal dit totale aantal posts op en zet de waarde om naar een integer type
    $total_posts = (int) $stmt->fetchColumn(); // haal dit totale aantal posts op en zet de waarde om naar een integer type

    // voer een query uit om specifiek het aantal posts te tellen dat vandaag is aangemaakt
    $stmt = $db->query('SELECT COUNT(*) FROM posts WHERE DATE(created_at) = CURDATE()'); // voer een query uit om specifiek het aantal posts te tellen dat vandaag is aangemaakt
    // haal het aantal gemaakte posts van vandaag op en zet het om naar een integer getal
    $posts_today = (int) $stmt->fetchColumn(); // haal het aantal gemaakte posts van vandaag op en zet het om naar een integer getal

    // voer een query uit om alle openstaande rapporten te tellen die nog verwerkt moeten worden
    $stmt = $db->query('SELECT COUNT(*) FROM reports WHERE status = "open"'); // voer een query uit om alle openstaande rapporten te tellen die nog verwerkt moeten worden
    // sla het aantal openstaande rapporten op als een integer in de variabele open_reports
    $open_reports = (int) $stmt->fetchColumn(); // sla het aantal openstaande rapporten op als een integer in de variabele open_reports

    // voeg alle losse variabelen samen in een array en stuur dit als json antwoord terug
    json_response(compact('total_users','new_users_week','dau','total_posts','posts_today','open_reports')); // voeg alle losse variabelen samen in een array en stuur dit als json antwoord terug
}

// controleer of de actie het ophalen van gebruikers is en of het een get verzoek is
if ($action === 'get_users' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    // haal de limiet op zet deze om naar integer en zorg dat het nooit hoger is dan honderd
    $limit  = min((int) ($_GET['limit']  ?? 25), 100); // haal de limiet op zet deze om naar integer en zorg dat het nooit hoger is dan honderd
    // haal de offset op voor paginering en zet deze waarde om naar een geldige integer
    $offset = (int) ($_GET['offset'] ?? 0); // haal de offset op voor paginering en zet deze waarde om naar een geldige integer
    // haal de zoekterm op en maak deze schoon met de helper functie clean tegen xss aanvallen
    $q      = clean($_GET['q'] ?? ''); // haal de zoekterm op en maak deze schoon met de helper functie clean tegen xss aanvallen

    // als er een zoekterm is ingevuld gaan we specifiek zoeken in de database tabel
    if ($q) {
        // zet wildcards rondom de zoekterm zodat er gezocht kan worden op delen van de tekst
        $like  = '%' . $q . '%'; // zet wildcards rondom de zoekterm zodat er gezocht kan worden op delen van de tekst
        // bereid de uitgebreide select query voor met filters op username email en volledige naam
        $stmt  = $db->prepare('
            SELECT id, username, email, full_name, avatar_path, is_admin, is_banned, created_at
            FROM users WHERE username LIKE ? OR email LIKE ? OR full_name LIKE ?
            ORDER BY created_at DESC LIMIT ? OFFSET ?
        '); // bereid de uitgebreide select query voor met filters op username email en volledige naam
        // voer de query uit en geef de parameters mee voor de zoekterm de limiet en de offset
        $stmt->execute([$like, $like, $like, $limit, $offset]); // voer de query uit en geef de parameters mee voor de zoekterm de limiet en de offset
    } else {
        // als er geen zoekterm is bereid dan een algemene select query voor gesorteerd op datum
        $stmt = $db->prepare('
            SELECT id, username, email, full_name, avatar_path, is_admin, is_banned, created_at
            FROM users ORDER BY created_at DESC LIMIT ? OFFSET ?
        '); // als er geen zoekterm is bereid dan een algemene select query voor gesorteerd op datum
        // voer de query uit met alleen de parameters voor de limiet en de offset voor paginering
        $stmt->execute([$limit, $offset]); // voer de query uit met alleen de parameters voor de limiet en de offset voor paginering
    }

    // haal alle resultaten van de uitgevoerde query op en stop ze in de gebruikers array
    $users = $stmt->fetchAll(); // haal alle resultaten van de uitgevoerde query op en stop ze in de gebruikers array
    // tel het totale aantal gebruikers in de database via de methode in het user model
    $total = $userModel->countAll(); // tel het totale aantal gebruikers in de database via de methode in het user model
    // stuur de array met gebruikers en het totale aantal netjes terug als een json respons
    json_response(compact('users', 'total')); // stuur de array met gebruikers en het totale aantal netjes terug als een json respons
}

// controleer of de actie het ophalen van posts is via een get methode verzoek
if ($action === 'get_posts' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    // haal de limiet op zet deze om naar integer en begrens deze op maximaal honderd stuks
    $limit  = min((int) ($_GET['limit']  ?? 30), 100); // haal de limiet op zet deze om naar integer en begrens deze op maximaal honderd stuks
    // haal de offset waarde op uit de get parameters en converteer deze naar een integer
    $offset = (int) ($_GET['offset'] ?? 0); // haal de offset waarde op uit de get parameters en converteer deze naar een integer
    // haal de eventuele zoekterm op en maak deze direct vrij van schadelijke code via clean
    $q      = clean($_GET['q'] ?? ''); // haal de eventuele zoekterm op en maak deze direct vrij van schadelijke code via clean

    // controleer of de gebruiker een specifieke zoekterm heeft meegegeven aan het get verzoek
    if ($q) {
        // voeg de sql wildcards toe aan de opgeschoonde zoekterm voor flexibel zoeken in kolommen
        $like = '%' . $q . '%'; // voeg de sql wildcards toe aan de opgeschoonde zoekterm voor flexibel zoeken in kolommen
        // bereid een ingewikkelde join query voor om posts en bijbehorende gebruikers te zoeken
        $stmt = $db->prepare('
            SELECT p.id, p.image_path, p.caption, p.created_at,
                   u.username, u.full_name
            FROM posts p JOIN users u ON u.id = p.user_id
            WHERE u.username LIKE ? OR u.full_name LIKE ? OR p.caption LIKE ?
            ORDER BY p.created_at DESC LIMIT ? OFFSET ?
        '); // bereid een ingewikkelde join query voor om posts en bijbehorende gebruikers te zoeken
        // voer de zoekquery uit met alle benodigde parameters voor de filters en paginering
        $stmt->execute([$like, $like, $like, $limit, $offset]); // voer de zoekquery uit met alle benodigde parameters voor de filters en paginering
    } else {
        // bereid de standaard join query voor om alle posts met gebruikersinformatie op te halen
        $stmt = $db->prepare('
            SELECT p.id, p.image_path, p.caption, p.created_at,
                   u.username, u.full_name
            FROM posts p JOIN users u ON u.id = p.user_id
            ORDER BY p.created_at DESC LIMIT ? OFFSET ?
        '); // bereid de standaard join query voor om alle posts met gebruikersinformatie op te halen
        // voer de standaard query uit waarbij alleen de limiet en offset worden meegegeven
        $stmt->execute([$limit, $offset]); // voer de standaard query uit waarbij alleen de limiet en offset worden meegegeven
    }

    // haal alle gevonden posts op uit het statement object en sla ze op in de array
    $posts = $stmt->fetchAll(); // haal alle gevonden posts op uit het statement object en sla ze op in de array
    // loop door elke individuele post heen met een referentie zodat we de data kunnen aanpassen
    foreach ($posts as &$p) {
        // voeg een handige menselijk leesbare tijdsaanduiding toe met de time ago helper functie
        $p['time_ago'] = time_ago($p['created_at']); // voeg een handige menselijk leesbare tijdsaanduiding toe met de time ago helper functie
    }
    // stuur de complete lijst met aangepaste posts terug naar de client als json data
    json_response(['posts' => $posts]); // stuur de complete lijst met aangepaste posts terug naar de client als json data
}

// controleer of de actie het ophalen van rapporten is via de get methode van http
if ($action === 'get_reports' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    // bereid de sql query voor om openstaande rapporten inclusief de naam van de melder op te halen
    $stmt = $db->prepare('
        SELECT r.*,
               u.username AS reporter_username
        FROM reports r
        JOIN users u ON u.id = r.reporter_id
        WHERE r.status = "open"
        ORDER BY r.created_at DESC
        LIMIT 50
    '); // bereid de sql query voor om openstaande rapporten inclusief de naam van de melder op te halen
    // voer het voorbereide statement uit om de openstaande meldingen daadwerkelijk op te vragen
    $stmt->execute(); // voer het voorbereide statement uit om de openstaande meldingen daadwerkelijk op te vragen
    // haal alle rijen met openstaande rapporten op en stop ze in de reports variabele
    $reports = $stmt->fetchAll(); // haal alle rijen met openstaande rapporten op en stop ze in de reports variabele
    // loop door de lijst met rapporten heen via een referentie om extra velden toe te voegen
    foreach ($reports as &$r) {
        // bereken hoe lang geleden het rapport is ingediend en voeg dit toe aan de array
        $r['time_ago'] = time_ago($r['created_at']); // bereken hoe lang geleden het rapport is ingediend en voeg dit toe aan de array
    }
    // stuur de verwerkte lijst met rapporten terug naar de administrator via een json respons
    json_response(['reports' => $reports]); // stuur de verwerkte lijst met rapporten terug naar de administrator via een json respons
}

// controleer of de actie het instellen van admin rechten is via een post verzoek
if ($action === 'set_admin' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // valideer het token tegen cross site request forgery om de veiligheid te garanderen
    csrf_verify(); // valideer het token tegen cross site request forgery om de veiligheid te garanderen
    // haal het id van de doelgebruiker op uit de post data en zet dit om naar een integer
    $target_id = (int) ($_POST['user_id'] ?? 0); // haal het id van de doelgebruiker op uit de post data en zet dit om naar een integer
    // haal de nieuwe admin status waarde op uit de post data en maak er een integer van
    $value     = (int) ($_POST['value']   ?? 0); // 1 = maak admin, 0 = verwijder admin

    // haal het eigen gebruikers id op uit de actieve sessie en converteer dit naar een integer
    $me = (int) $_SESSION['user_id']; // haal het eigen gebruikers id op uit de actieve sessie en converteer dit naar een integer
    // controleer of het id van de doelgebruiker toevallig gelijk is aan je eigen gebruikers id
    if ($target_id === $me) {
        // stuur een foutmelding met code 403 terug omdat je jezelf niet mag degraderen als admin
        json_response(['error' => 'cannot_change_self'], 403); // stuur een foutmelding met code 403 terug omdat je jezelf niet mag degraderen als admin
    }

    // verander de admin rechten van de doelgebruiker in de database via de methode van het model
    $userModel->setAdmin($target_id, (bool) $value); // verander de admin rechten van de doelgebruiker in de database via de methode van het model
    // geef een succesvolle json status terug met daarin de zojuist ingestelde boolean waarde
    json_response(['ok' => true, 'is_admin' => (bool) $value]); // geef een succesvolle json status terug met daarin de zojuist ingestelde boolean waarde
}

// controleer of de actie het indienen van een rapport door een gebruiker via post betreft
if ($action === 'submit_report' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // controleer het csrf token om er zeker van te zijn dat het formulier legitiem is verzonden
    csrf_verify(); // controleer het csrf token om er zeker van te zijn dat het formulier legitiem is verzonden
    // haal het id van de ingelogde gebruiker op uit de huidige actieve sessie variabele
    $user_id = (int) $_SESSION['user_id']; // haal het id van de ingelogde gebruiker op uit de huidige actieve sessie variabele
    // haal het type van de melding op uit de post data en zet het standaard naar leeg
    $type    = $_POST['type'] ?? ''; // haal het type van de melding op uit de post data en zet het standaard naar leeg
    // haal het referentie id van het gerapporteerde object op en zet dit om naar een integer
    $ref_id  = (int) ($_POST['ref_id'] ?? 0); // haal het referentie id van het gerapporteerde object op en zet dit om naar een integer
    // haal de opgegeven reden op en maak deze direct schoon met de clean helper functie
    $reason  = clean($_POST['reason'] ?? ''); // haal de opgegeven reden op en maak deze direct schoon met de clean helper functie

    // controleer of het type wel geldig is en of er wel een referentie id en reden zijn ingevuld
    if (!in_array($type, ['post','account','comment']) || !$ref_id || !$reason) {
        // stuur een foutmelding met code 400 terug als de invoergegevens niet compleet of fout zijn
        json_response(['error' => 'invalid'], 400); // stuur een foutmelding met code 400 terug als de invoergegevens niet compleet of fout zijn
    }
    // controleer met behulp van mb_strlen of de ingevulde reden niet langer is dan 255 tekens
    if (mb_strlen($reason) > 255) {
        // stuur een bad request foutmelding met code 400 terug als de tekst te lang is voor de database
        json_response(['error' => 'too_long'], 400); // stuur een bad request foutmelding met code 400 terug als de tekst te lang is voor de database
    }

    // bereid de insert query voor om het nieuwe rapport veilig in de reports tabel op te slaan
    $db->prepare('INSERT INTO reports (reporter_id, type, ref_id, reason) VALUES (?, ?, ?, ?)')
       // voer de query uit en geef de array met alle opgeschoonde parameters mee aan het statement
       ->execute([$user_id, $type, $ref_id, $reason]);

    // geef een succesvolle json status terug aan de client zodat deze weet dat het opslaan is gelukt
    json_response(['ok' => true]); // geef een succesvolle json status terug aan de client zodat deze weet dat het opslaan is gelukt
}

// haal de posts op die nog wachten op goedkeuring voor de landing page
if ($action === 'get_pending_posts' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $limit  = min((int) ($_GET['limit'] ?? 30), 100); // haal de limiet op zet deze om naar integer en zorg dat het nooit hoger is dan honderd
    $stmt = $db->prepare('
        SELECT p.id, p.image_path, p.caption, p.created_at,
               u.username, u.avatar_path
        FROM posts p JOIN users u ON u.id = p.user_id
        WHERE p.landing_approved = 0
        ORDER BY p.created_at DESC
        LIMIT ?
    ');

    $stmt->execute([$limit]);
    $posts = $stmt->fetchAll();

    foreach ($posts as &$p) {
        $p['time_ago'] = time_ago($p['created_at']); // voeg een handige menselijk leesbare tijdsaanduiding toe
    }

    $total = (int) $db->query('SELECT COUNT(*) FROM posts WHERE landing_approved = 0')->fetchColumn();

    json_response(['posts' => $posts, 'total' => $total]);
}

// keur een post goed of af voor gebruik op de landing page
if ($action === 'approve_post' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $post_id = (int) ($_POST['post_id'] ?? 0);
    $db->prepare('UPDATE posts SET landing_approved = 1 WHERE id = ?')->execute([$post_id]); // keur post goed
    json_response(['ok' => true]);
}

if ($action === 'reject_post' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $post_id = (int) ($_POST['post_id'] ?? 0);
    $db->prepare('UPDATE posts SET landing_approved = -1 WHERE id = ?')->execute([$post_id]); // keur post af
    json_response(['ok' => true]);
}

json_response(['error' => 'unknown_action'], 400); // als er geen enkele bekende actie is getriggerd stuur dan een algemene json foutmelding terug