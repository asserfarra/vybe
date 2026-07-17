<?php
// ASSER

// dit bestand toont de juridische pagina's als over, privacy, gebruiksvoorwaarden en cookies
// welke sectie er getoond wordt hangt af van de ?page= parameter in de url

$page = $_GET['page'] ?? 'about';
// vertaal de page parameter naar een leesbare paginatitel
$titles = [
    'about'   => 'Over Vybe',
    'privacy' => 'Privacybeleid',
    'terms'   => 'Gebruiksvoorwaarden',
    'cookies' => 'Cookiebeleid',
];
// als er een onbekende pagina gevraagd wordt vallen we terug op de over-pagina
$title = $titles[$page] ?? 'Over Vybe';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/svg+xml" href="/assets/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script src="/assets/js/darkmode.js?v=2"></script>
    <title><?= htmlspecialchars($title) ?> — Vybe</title>
    <link rel="stylesheet" href="/assets/css/style.css?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wght@300;400;600;700&family=Syne:wght@700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/legal.css?v=1">
</head>
<body>
<div class="legal-wrap">

    <nav class="legal-nav">
        <a href="/" class="legal-logo">
            <span class="logo-icon">◆</span>
            <span class="logo-text">Vybe</span>
        </a>
        <a href="javascript:history.back()" class="legal-back">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="15 18 9 12 15 6"/></svg>
            Terug
        </a>
    </nav>

    <div class="legal-tabs">
        <a href="?page=about"   class="legal-tab <?= $page === 'about'   ? 'active' : '' ?>">Over Vybe</a>
        <a href="?page=privacy" class="legal-tab <?= $page === 'privacy' ? 'active' : '' ?>">Privacybeleid</a>
        <a href="?page=terms"   class="legal-tab <?= $page === 'terms'   ? 'active' : '' ?>">Voorwaarden</a>
        <a href="?page=cookies" class="legal-tab <?= $page === 'cookies' ? 'active' : '' ?>">Cookies</a>
    </div>

    <div class="legal-content">

        <?php if ($page === 'about'): ?>
        <div class="legal-hero">
            <h1>Over Vybe</h1>
            <p class="meta">Versie 0.1.0 Beta · In ontwikkeling sinds 2026</p>
        </div>

        <div class="legal-section">
            <h2>Wat is Vybe?</h2>
            <p>Vybe is een sociaal platform waar mensen authentieke momenten met elkaar kunnen delen. We geloven dat sociale media terug naar de basis moet: echte verbindingen, echte verhalen, zonder algoritmes die bepalen wat je ziet.</p>
            <p>Het platform is momenteel in Beta en wordt actief ontwikkeld. Functies worden regelmatig toegevoegd en verbeterd.</p>
        </div>

        <div class="legal-section">
            <h2>Onze missie</h2>
            <div class="legal-highlight"><p>Vybe is gebouwd voor echte verbindingen. We zetten de gebruiker centraal — geen advertenties, geen manipulatieve feeds, geen uitbuiting van je aandacht.</p></div>
            <p>We willen een plek creëren waar je jezelf kunt zijn, zonder de druk van likes of volgers. Vybe is advertentievrij en wordt gefinancierd door de gemeenschap zelf.</p>
        </div>

        <div class="legal-section">
            <h2>Het team</h2>
            <p>Vybe wordt gebouwd door een klein, gepassioneerd team met een grote droom. We zijn bereikbaar via:</p>
            <ul>
                <li>E-mail: vybe@rijnlandslyceum-rlo.nl</li>
                <li>Instagram: @vybe.app</li>
                <li>Pers: pers@vybe.app</li>
            </ul>
        </div>

        <div class="legal-section">
            <h2>Roadmap</h2>
            <ul>
                <li>✅ Feed, profiel, stories, berichten, zoeken</li>
                <li>✅ Upload systeem met filters</li>
                <li>🚧 Reels / korte video's</li>
                <li>🚧 Groepschats</li>
                <li>🔜 Creator tools & statistieken</li>
                <li>🔜 Mobiele app (iOS & Android)</li>
            </ul>
        </div>

        <?php elseif ($page === 'privacy'): ?>
        <div class="legal-hero">
            <h1>Privacybeleid</h1>
            <p class="meta">Laatste update: 17 mei 2026 · Van toepassing op alle Vybe diensten</p>
        </div>

        <div class="legal-toc">
            <h3>Inhoudsopgave</h3>
            <ol>
                <li><a href="#p1">Welke gegevens verzamelen we</a></li>
                <li><a href="#p2">Hoe we je gegevens gebruiken</a></li>
                <li><a href="#p3">Delen van gegevens</a></li>
                <li><a href="#p4">Jouw rechten (AVG)</a></li>
                <li><a href="#p5">Beveiliging</a></li>
                <li><a href="#p6">Cookies</a></li>
                <li><a href="#p7">Contact</a></li>
            </ol>
        </div>

        <div class="legal-section" id="p1">
            <h2>1. Welke gegevens verzamelen we</h2>
            <p>Vybe verzamelt alleen de gegevens die nodig zijn om het platform te laten werken:</p>
            <ul>
                <li><strong>Accountgegevens:</strong> naam, e-mailadres, gebruikersnaam, geboortedatum</li>
                <li><strong>Profielgegevens:</strong> profielfoto, bio, website</li>
                <li><strong>Content:</strong> foto's, video's, teksten die je plaatst</li>
                <li><strong>Gebruiksgegevens:</strong> IP-adres, apparaattype, browsertype, logboeken</li>
                <li><strong>Communicatie:</strong> berichten die je verstuurt via het platform</li>
            </ul>
        </div>

        <div class="legal-section" id="p2">
            <h2>2. Hoe we je gegevens gebruiken</h2>
            <p>We gebruiken jouw gegevens uitsluitend voor:</p>
            <ul>
                <li>Het leveren en verbeteren van Vybe</li>
                <li>Beveiligings- en fraudepreventie</li>
                <li>Communicatie over jouw account (geen spam)</li>
                <li>Wettelijke verplichtingen</li>
            </ul>
            <div class="legal-highlight"><p>We verkopen jouw gegevens nooit aan derden. Nooit. Punt.</p></div>
        </div>

        <div class="legal-section" id="p3">
            <h2>3. Delen van gegevens</h2>
            <p>We delen jouw gegevens alleen in de volgende gevallen:</p>
            <ul>
                <li>Met dienstverleners die ons helpen het platform te draaien (hosting, e-mail), altijd onder verwerkersovereenkomst</li>
                <li>Bij wettelijke verplichting (rechterlijk bevel e.d.)</li>
                <li>Met jouw expliciete toestemming</li>
            </ul>
        </div>

        <div class="legal-section" id="p4">
            <h2>4. Jouw rechten (AVG)</h2>
            <p>Als EU-burger heb je onder de Algemene Verordening Gegevensbescherming (AVG) de volgende rechten:</p>
            <ul>
                <li><strong>Inzage:</strong> je kunt een kopie opvragen van je gegevens</li>
                <li><strong>Rectificatie:</strong> onjuiste gegevens laten aanpassen</li>
                <li><strong>Verwijdering:</strong> je account en alle bijbehorende gegevens laten verwijderen</li>
                <li><strong>Bezwaar:</strong> bezwaar maken tegen bepaalde verwerkingen</li>
                <li><strong>Overdraagbaarheid:</strong> je data exporteren in een gangbaar formaat</li>
            </ul>
            <p>Stuur een verzoek naar privacy@vybe.app. We reageren binnen 30 dagen.</p>
        </div>

        <div class="legal-section" id="p5">
            <h2>5. Beveiliging</h2>
            <p>We nemen de beveiliging van jouw gegevens serieus. Wachtwoorden worden gehasht (bcrypt), verbindingen versleuteld (TLS 1.3), en we passen toegangsbeheer toe op basis van het minimale-privilege-principe.</p>
        </div>

        <div class="legal-section" id="p6">
            <h2>6. Cookies</h2>
            <p>We gebruiken een beperkt aantal cookies — zie ons <a href="?page=cookies" style="color:#0095f6;">Cookiebeleid</a> voor details.</p>
        </div>

        <div class="legal-section" id="p7">
            <h2>7. Contact</h2>
            <p>Vragen over dit beleid? Stuur een e-mail naar <strong>privacy@vybe.app</strong> of schrijf naar: Vybe B.V., Zoetermeer, Nederland.</p>
        </div>

        <?php elseif ($page === 'terms'): ?>
        <div class="legal-hero">
            <h1>Gebruiksvoorwaarden</h1>
            <p class="meta">Laatste update: 17 mei 2026 · Door gebruik te maken van Vybe ga je akkoord met deze voorwaarden</p>
        </div>

        <div class="legal-toc">
            <h3>Inhoudsopgave</h3>
            <ol>
                <li><a href="#t1">Gebruik van het platform</a></li>
                <li><a href="#t2">Jouw account</a></li>
                <li><a href="#t3">Content en intellectueel eigendom</a></li>
                <li><a href="#t4">Verboden gedrag</a></li>
                <li><a href="#t5">Aansprakelijkheid</a></li>
                <li><a href="#t6">Wijzigingen</a></li>
                <li><a href="#t7">Toepasselijk recht</a></li>
            </ol>
        </div>

        <div class="legal-section" id="t1">
            <h2>1. Gebruik van het platform</h2>
            <p>Vybe is een sociaal platform bedoeld voor het delen van foto's, video's en berichten. Om gebruik te maken van Vybe moet je minimaal 16 jaar oud zijn. Door een account aan te maken verklaar je dat je aan deze leeftijdseis voldoet.</p>
        </div>

        <div class="legal-section" id="t2">
            <h2>2. Jouw account</h2>
            <p>Je bent verantwoordelijk voor alle activiteiten die plaatsvinden via jouw account. Houd je wachtwoord geheim en meld verdacht gedrag direct via onze meldknop of via vybe@rijnlandslyceum-rlo.nl.</p>
            <p>We behouden ons het recht voor accounts te deactiveren die deze voorwaarden schenden.</p>
        </div>

        <div class="legal-section" id="t3">
            <h2>3. Content en intellectueel eigendom</h2>
            <p>Jij behoudt het auteursrecht op content die je plaatst. Door content te plaatsen geef je Vybe een niet-exclusieve, royaltyvrije licentie om deze te tonen op het platform.</p>
            <div class="legal-highlight"><p>We claimen geen eigendom van jouw foto's, video's of teksten. Wat van jou is, blijft van jou.</p></div>
        </div>

        <div class="legal-section" id="t4">
            <h2>4. Verboden gedrag</h2>
            <p>Het is niet toegestaan om:</p>
            <ul>
                <li>Illegale of schadelijke content te plaatsen</li>
                <li>Anderen te intimideren, bedreigen of pesten</li>
                <li>Nep-accounts aan te maken of anderen na te doen</li>
                <li>Spam of geautomatiseerde berichten te sturen</li>
                <li>Het platform te misbruiken om malware te verspreiden</li>
                <li>Content te plaatsen die de intellectuele eigendomsrechten van anderen schendt</li>
            </ul>
        </div>

        <div class="legal-section" id="t5">
            <h2>5. Aansprakelijkheid</h2>
            <p>Vybe is niet aansprakelijk voor schade die voortvloeit uit het gebruik van het platform, tenzij er sprake is van opzet of grove nalatigheid van onze kant. Het platform wordt aangeboden 'as is' — we garanderen geen ononderbroken werking.</p>
        </div>

        <div class="legal-section" id="t6">
            <h2>6. Wijzigingen</h2>
            <p>We kunnen deze voorwaarden van tijd tot tijd bijwerken. Bij wezenlijke wijzigingen ontvang je een melding via je e-mailadres of binnen de app. Voortgezet gebruik van Vybe na een update geldt als akkoord met de nieuwe voorwaarden.</p>
        </div>

        <div class="legal-section" id="t7">
            <h2>7. Toepasselijk recht</h2>
            <p>Op deze voorwaarden is Nederlands recht van toepassing. Geschillen worden voorgelegd aan de bevoegde rechter in Den Haag, Nederland.</p>
        </div>

        <?php elseif ($page === 'cookies'): ?>
        <div class="legal-hero">
            <h1>Cookiebeleid</h1>
            <p class="meta">Laatste update: 17 mei 2026</p>
        </div>

        <div class="legal-section">
            <h2>Wat zijn cookies?</h2>
            <p>Cookies zijn kleine tekstbestandjes die op jouw apparaat worden opgeslagen wanneer je een website bezoekt. Ze helpen websites jou te herkennen bij een volgend bezoek en bepaalde voorkeuren te onthouden.</p>
        </div>

        <div class="legal-section">
            <h2>Welke cookies gebruikt Vybe?</h2>

            <p><strong>🔒 Noodzakelijke cookies (altijd actief)</strong></p>
            <p>Deze cookies zijn essentieel voor de werking van Vybe. Zonder deze cookies kun je niet inloggen of gebruik maken van de basisfuncties.</p>
            <ul>
                <li><code style="font-family:monospace;background:var(--bg-tertiary);padding:0.125rem 0.375rem;border-radius:4px;">vybe_session</code> — houdt je ingelogd (verloopt na 30 dagen)</li>
                <li><code style="font-family:monospace;background:var(--bg-tertiary);padding:0.125rem 0.375rem;border-radius:4px;">vybe_csrf</code> — beveiligingstoken tegen CSRF-aanvallen</li>
            </ul>

            <p style="margin-top:1.25rem;"><strong>⚙️ Functionele cookies (optioneel)</strong></p>
            <p>Deze cookies onthouden jouw voorkeuren zoals thema, taal en feedinstellingen.</p>
            <ul>
                <li><code style="font-family:monospace;background:var(--bg-tertiary);padding:0.125rem 0.375rem;border-radius:4px;">vybe_prefs</code> — gebruikersvoorkeuren (thema, taal)</li>
            </ul>

            <div class="legal-highlight"><p>Vybe gebruikt <strong>geen</strong> tracking-cookies, advertentiecookies of cookies van derde partijen voor analytische doeleinden zonder jouw toestemming.</p></div>
        </div>

        <div class="legal-section">
            <h2>Hoe kun je cookies beheren?</h2>
            <p>Je kunt cookies beheren via je browserinstellingen. Houd er rekening mee dat het uitschakelen van noodzakelijke cookies invloed heeft op de werking van Vybe.</p>
            <p>Instructies per browser:</p>
            <ul>
                <li>Chrome: Instellingen → Privacy en beveiliging → Cookies</li>
                <li>Firefox: Instellingen → Privacy & beveiliging</li>
                <li>Safari: Voorkeuren → Privacy</li>
                <li>Edge: Instellingen → Cookies en sitemachtigingen</li>
            </ul>
        </div>

        <div class="legal-section">
            <h2>Contact</h2>
            <p>Vragen over ons cookiebeleid? Stuur een e-mail naar <strong>privacy@vybe.app</strong>.</p>
        </div>
        <?php endif; ?>

    </div>

    <div class="legal-footer">
        <div>© 2026 Vybe B.V. · Zoetermeer, Nederland</div>
        <div style="display:flex;gap:1.5rem;">
            <a href="?page=privacy" style="color:inherit;text-decoration:none;">Privacy</a>
            <a href="?page=terms" style="color:inherit;text-decoration:none;">Voorwaarden</a>
            <a href="?page=cookies" style="color:inherit;text-decoration:none;">Cookies</a>
            <a href="?page=about" style="color:inherit;text-decoration:none;">Over</a>
        </div>
    </div>
</div>
</body>
</html>
