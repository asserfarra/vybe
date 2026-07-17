// JACK

// toont een voorbeeld van de geselecteerde afbeelding boven het formulier
function preview(e) {
    const file = e.target.files[0];
    if (!file) return;
    const img = document.getElementById('previewImg');
    img.src = URL.createObjectURL(file);
    img.style.display = 'block';
    document.getElementById('dropContent').style.display = 'none';
}

// drag event handler voor de dropzone, voegt de dragover klasse toe of verwijdert die
function ev(e, cls) { e.preventDefault(); document.getElementById('dropZone').classList.toggle('dragover', cls==='dragover'); }

// verwerkt een afbeelding die over de dropzone gesleept is
// we zetten het bestand in het file input element zodat het meegestuurd wordt bij submit
function drop(e) {
    e.preventDefault();
    document.getElementById('dropZone').classList.remove('dragover');
    const dt = new DataTransfer();
    dt.items.add(e.dataTransfer.files[0]);
    document.getElementById('fileInput').files = dt.files;
    const fakeEvt = { target: document.getElementById('fileInput') };
    preview(fakeEvt);
}

// telt de tekens in de caption en kleurt de teller rood als het te lang wordt
function updateCount() {
    const len = document.getElementById('captionInput').value.length;
    const el  = document.getElementById('charCount');
    el.textContent = len;
    el.style.color = len > 2000 ? '#ef4444' : 'var(--text-tertiary)';
}

// wisselt tussen story modus en gewone post modus
// bij story modus worden locatie en post instellingen verborgen
function toggleStoryMode() {
    const isStory = document.getElementById('storyToggle').checked;
    const settings = document.getElementById('postSettingsSection');
    const locationRow = document.querySelector('.form-row');
    if (isStory) {
        settings.style.display = 'none';
        if (locationRow) locationRow.style.display = 'none';
    } else {
        settings.style.display = 'block';
        if (locationRow) locationRow.style.display = 'flex';
    }
}

// als de pagina geopend wordt met het story vinkje vooringesteld zet dan meteen story modus aan
document.addEventListener('DOMContentLoaded', () => {
    if (document.body.dataset.presetStory === '1') {
        toggleStoryMode();
    }
});
