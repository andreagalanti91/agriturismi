# Anteprime statiche della sola homepage

Proposte di redesign veloci: **solo la homepage**, con lo stesso design del tema
WordPress di Fattoria Nerbona (https://andreagalanti.it/nerbona/). Le voci di
menu e i link verso le altre pagine sono visibili ma **disabilitati**.

```
static-previews/
  _assets/preview.css    stile comune (tutti i colori sono variabili)
  _assets/preview.js     comportamento comune (menu, schede, carosello, mappa)
  build.py               genera <id>/index.html da <id>/content.json
  <id>/content.json      testi, foto, recapiti
  <id>/theme.css         colori e font del cliente
  <id>/logo.svg          logo chiaro (si vede su fondo scuro)
  <id>/fonts/*.woff2     font del cliente + licenza OFL
  <id>/img/*.webp        foto
```

```bash
python3 static-previews/build.py            # tutti
python3 static-previews/build.py <id>       # uno solo
```

Su GitHub Pages ogni cartella esce a `https://andreagalanti91.github.io/agriturismi/<id>/`
(lo script `scripts/build-pages.mjs` le copia). I percorsi sono relativi: la
cartella `<id>` insieme a `_assets` si può caricare su qualsiasi hosting.

## theme.css

Ridefinisce le variabili di `_assets/preview.css` e dichiara i font:

```css
@font-face { font-family: "Lora"; font-style: normal; font-weight: 400; font-display: swap; src: url("fonts/lora-latin-400-normal.woff2") format("woff2"); }
/* ... italic 400, 500 normal/italic del serif; il sans in 400-700 o variabile ... */
:root {
  --ink: #2a1f18;        /* testo */
  --brown: #4a3426;      /* bottoni scuri */
  --brown-hover: #3a291e;
  --deep: #2c2018;       /* fondi scuri, barra in alto */
  --story: #231912;      /* fondo della sezione storia */
  --night: #1b1410;      /* fondo più scuro, velature */
  --panel-deep: #1e1611;
  --cream: #f3ebdf;      /* testo su scuro, fondi chiari */
  --paper: #fbf7f0;      /* fondo pagina */
  --sand: #f1e8da;
  --wheat: #e9dfcd;
  --ochre: #dca66a;      /* accento: pulsanti, dettagli */
  --ochre-soft: #e8c38f;
  --on-ochre: #2a1f18;   /* testo sopra l'accento */
  --muted: #6a5a4d;
  --muted-soft: #8b7867;
  --line: rgba(42, 31, 24, 0.16);
  --line-light: rgba(243, 235, 223, 0.18);
  --rule: #b08a66;       /* trattino davanti agli occhielli */
  --font-display: "Lora", Georgia, serif;
  --font-body: "Nunito Sans", Arial, sans-serif;
}
```

## content.json

Gli alloggi sono un carosello come quello dei servizi (uno per scheda); ogni
slide ha il pulsante di prenotazione, o WhatsApp/email se manca `booking`.

Tutte le sezioni tranne `hero`, `contact_section` sono facoltative: se manca la
chiave, la sezione non compare. Nei titoli `\n` va a capo e `*parola*` è in
corsivo colorato. Un oggetto con `"href"` è un link vero (usare solo ancore
interne come `#alloggi`, o indirizzi esterni come il motore di prenotazione);
**senza `href` il link è disabilitato**.

```json
{
  "seo_title": "Podere Esempio | Agriturismo a Siena",
  "seo_description": "Una frase, massimo 155 caratteri.",
  "brand": { "prefix": "Agriturismo", "name": "Podere Esempio", "short": "Esempio",
             "cin": "IT052...", "vat": "01234567890", "legal_name": "Az. Agr. Podere Esempio" },
  "contact": {
    "phone": "+390577000000", "phone_display": "+39 0577 000000",
    "phone2": "+393330000000", "phone2_display": "+39 333 000 0000",
    "whatsapp": "+393330000000", "whatsapp_message": "Buongiorno, vorrei informazioni sulla disponibilità",
    "email": "info@esempio.it",
    "address": ["Località Esempio 1", "53100 Siena (SI)", "Toscana, Italia"],
    "lat": 43.32, "lng": 11.33,
    "social": [{ "label": "Instagram", "href": "https://www.instagram.com/..." }]
  },
  "booking": { "url": "https://motore.esempio/...", "label": "Prenota", "cta": "Verifica disponibilità" },
  "nav": [
    { "label": "Camere", "children": [{ "label": "Doppia" }, { "label": "Suite" }] },
    { "label": "Servizi" }, { "label": "Esperienze" }, { "label": "Contatti", "href": "#contatti" }
  ],
  "hero": {
    "image": "img/hero.webp",
    "label": ["Agriturismo", "Siena"],
    "title": "Riga uno,\nriga due.",
    "intro": "Una o due frasi.",
    "cta": { "label": "Scopri le camere", "href": "#alloggi" },
    "pillars": ["Piscina", "Colazione inclusa", "Siena 10 km"]
  },
  "story": {
    "ghost": "ESEMPIO", "number": "01", "kicker": "La storia",
    "title": "Tre righe\ndi titolo\n*in corsivo.*",
    "main": { "src": "img/story-main.webp", "alt": "...", "caption": "..." },
    "aerial": { "src": "img/story-detail.webp", "alt": "...", "caption": "43°19′ N · 11°19′ E" },
    "subkicker": "Una famiglia, una terra",
    "text": ["Paragrafo.", "Altro paragrafo (facoltativo)."]
  },
  "stays": {
    "kicker": "Dormire a Esempio", "title": "Sei camere, un solo paesaggio.", "lead": "...",
    "tabs": [
      { "label": "Camere", "intro": "(facoltativo)",
        "items": [{ "image": "img/stay-doppia.webp", "alt": "...", "meta": "Camera doppia", "guests": "2 ospiti", "name": "Girasole",
                   "text": "(facoltativo)", "details": ["(facoltativi)"] }] }
    ]
  },
  "features": [
    { "id": "piscina", "side": "left", "image": "img/feature-piscina.webp", "alt": "...",
      "kicker": "La piscina", "title": "...", "text": "...", "cta": { "label": "Scopri" } }
  ],
  "services": {
    "script": "Servizi", "kicker": "Ospitalità a Esempio", "title": "Tutto a portata di mano,\nniente di troppo.", "text": "...",
    "slides": [{ "image": "img/slide-colazione.webp", "alt": "...", "kicker": "Ogni mattina", "title": "Colazione", "text": "...", "details": ["..."] }],
    "info": { "title": "Info e dettagli", "text": "...", "link_label": "Tutti i servizi",
              "items": [{ "label": "Check-in", "value": "Dalle 15", "text": "..." }] }
  },
  "trail": {
    "id": "vigneti", "number": "12", "unit": "ettari", "kicker": "...", "title": "...", "text": "...",
    "main": "img/trail-main.webp", "main_alt": "...", "detail": "img/trail-detail.webp", "detail_alt": "...",
    "from": "(facoltativo)", "to": "(facoltativo)"
  },
  "around": {
    "kicker": "Nei dintorni", "title": "...", "text": "...",
    "panel_kicker": "A poca distanza", "panel_title": "Sei tappe da non perdere",
    "rings": [5, 15, 40],
    "stops": [{ "name": "Siena", "short": "Siena", "distance": "12 km", "type": "Città d'arte",
                "text": "Una o due frasi.", "lat": 43.3188, "lng": 11.3308 }]
  },
  "cards": {
    "kicker": "Oltre il soggiorno", "title": "...",
    "items": [{ "image": "img/card-1.webp", "alt": "...", "meta": "...", "title": "...", "text": "..." }]
  },
  "reviews": {
    "kicker": "Dicono di noi", "title": "Chi viene, di solito torna.",
    "items": [{ "source": "Google", "score": "5/5", "title": "(facoltativo)", "text": "Citazione vera.", "author": "Nome C.", "date": "Agosto 2025" }]
  },
  "contact_section": {
    "image": "img/contact.webp", "alt": "...", "kicker": "Il vostro soggiorno",
    "title": "Vi aspettiamo a Esempio.", "text": "...", "dock_title": "Vi rispondiamo di persona."
  }
}
```
