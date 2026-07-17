<?php
// ASSER

//  consent banner voor gdpr compliance, dit bestand kan onderaan elke pagina worden geinclude

// dit bestand kan via een php include statement onderaan elke pagina worden toegevoegd
// het is ook los te gebruiken als een op zichzelf staand stukje code met css en js erin
?> <!-- hier eindigt het php gedeelte en gaan we verder met html -->
<!-- ===== COOKIE CONSENT BANNER ===== -->
<div id="cookieBanner"> <!-- div staat standaard verstopt, wordt zichtbaar via js als er geen toestemming is opgeslagen -->
<link rel="stylesheet" href="/assets/css/cookie-banner.css"> <!-- externe stylesheet met alle cookie banner stijlen erin -->

    <!-- bovenste sectie met het cookieicoontje, titel en beschrijving -->
    <div class="cb-top">
        <div class="cb-icon">🍪</div> <!-- emoji cookie icoontje links -->
        <div>
            <div class="cb-title">Vybe gebruikt cookies</div> <!-- grote titel -->
            <p class="cb-text">
                We gebruiken cookies om het platform goed te laten werken en jouw ervaring te verbeteren.
                Lees meer in ons <a href="/pages/legal?page=cookies">cookiebeleid</a>. <!-- link naar de volledige terms -->
            </p>
        </div>
    </div>

    <!-- uitklapbaar menu met individuele cookie schakelaars -->
    <div class="cb-toggles" id="cbToggles"> <!-- dit paneel blijft verborgen totdat de gebruiker op aanpassen klikt -->
        <div class="cb-toggle-row"> <!-- eerste rij: noodzakelijke cookies (altijd aan) -->
            <div>
                <div class="cb-toggle-label">Noodzakelijke cookies</div> <!-- titel voor de schakelaar -->
                <div class="cb-toggle-sub">Vereist voor inloggen en basiswerking</div> <!-- subtekst legit waarom deze cookies nodig zijn -->
            </div>
            <label class="cb-mini-toggle">
                <input type="checkbox" checked disabled> <!-- altijd aangevinkt, kan niet worden uitgeschakeld want ze zijn verplicht -->
                <div class="cb-mini-track"></div> <!-- achtergrond van de toggle switch -->
                <div class="cb-mini-thumb"></div> <!-- ronde knop die heen en weer schuift -->
            </label>
        </div>
        <div class="cb-toggle-row"> <!-- tweede rij: functionele cookies (kan aan of uit) -->
            <div>
                <div class="cb-toggle-label">Functionele cookies</div>
                <div class="cb-toggle-sub">Onthoudt jouw voorkeuren (thema, taal)</div> <!-- uitleg wat functionele cookies doen -->
            </div>
            <label class="cb-mini-toggle">
                <input type="checkbox" id="cbFunctional" checked> <!-- kan aan of uit gezet worden door de gebruiker -->
                <div class="cb-mini-track"></div>
                <div class="cb-mini-thumb"></div>
            </label>
        </div>
    </div>

    <!-- drie actieknoppen onderaan de banner: accepteren, negeren of aanpassen -->
    <div class="cb-actions">
        <button class="cb-btn cb-btn-all" onclick="acceptAll()">Alles accepteren</button> <!-- blauwe primaire knop voor alles akkoord -->
        <button class="cb-btn cb-btn-necessary" onclick="acceptNecessary()">Alleen noodzakelijk</button> <!-- grijze knop voor minimum cookies -->
        <button class="cb-btn cb-btn-custom" onclick="toggleCustom(this)">Aanpassen</button> <!-- knop om het togglemenu open te klappen -->
    </div>
</div>
<script src="/assets/js/cookie-banner.js?v=2"></script>
<!-- ===== /COOKIE CONSENT BANNER ===== -->