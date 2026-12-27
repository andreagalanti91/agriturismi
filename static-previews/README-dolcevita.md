# Anteprime sul modello Dolcevita

Seconda famiglia di homepage statiche, con il design del sito Dolcevita
(https://www.dolcevitatuscany.it/new/). Convivono con quelle di `build.py`:
una cartella che contiene `dolcevita.json` è di questa famiglia.

    python3 static-previews/build_dolcevita.py          # tutte
    python3 static-previews/build_dolcevita.py <id>     # una sola

Ogni cartella ha `dolcevita.json` (testi, recapiti, foto), `img/*.webp` e la
`index.html` generata: si modifica il JSON e si rilancia lo script. Stile,
font e foto dei dintorni sono comuni, in `_assets/dolcevita/`.

- `palette`: terra, olivo, vino, pietra, notte, ocra, bosco, rosa
- `font`: fraunces, playfair, cormorant, newsreader
- `*parola*` nei titoli e nei testi diventa corsivo
- una foto è `["nome", "testo alternativo"]`, cioè `img/nome.webp`; con
  `luoghi/siena-g` si usa una foto comune dei dintorni
- le sezioni `esperienza`, `alloggi`, `evidenza`, `chi`, `servizi` e
  `galleria` sono facoltative: se mancano, spariscono anche dal menu

- `scena` {`foto`, `t`, `p`}: dopo `casa`, il quadro che si allarga a tutto
  schermo mentre si scorre, con il titolo che compare parola per parola
- `panorama` {`foto`, `t`}: la foto larga che scorre sopra ai dintorni
- `alloggi.largo: true`: foto larghe con il nome sotto, per foto che hanno già
  una scritta dentro

Foto e video di esempio, quando la struttura non ne ha di adatti:

- `repertorio/<nome>`: foto di Siena, San Gimignano e Chianti
- `video/<nome>`: video muto in ciclo (`.mp4` più `.webp` come primo
  fotogramma); si scarica solo quando sta per comparire
- si usano al posto di qualunque foto; il piede della pagina dice da solo che
  sono di repertorio. Autori e licenze in `_assets/dolcevita/crediti.html`: una
  foto nuova va aggiunta lì
- mai una foto di repertorio per una camera o per la casa: solo per paesaggi,
  città, cibo e atmosfera
- se il taglio nasconde il soggetto: terzo elemento della foto (`"28% 50%"`) o
  le tabelle `FUOCO` e `FUOCO_X` in `build_dolcevita.py`

Le pagine sono `noindex` e riportano in fondo che non sono il sito ufficiale.
Testi e foto vengono dai siti attuali delle strutture: prima di andare online
su un dominio vero vanno confermati dal cliente, insieme al CIN.
