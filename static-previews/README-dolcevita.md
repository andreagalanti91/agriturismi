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

Le pagine sono `noindex` e riportano in fondo che non sono il sito ufficiale.
Testi e foto vengono dai siti attuali delle strutture: prima di andare online
su un dominio vero vanno confermati dal cliente, insieme al CIN.
