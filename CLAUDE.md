# Istruzioni per Claude

Piattaforma per i siti di strutture ricettive italiane: un solo codice
sorgente, un sito per cliente, tutti con la stessa struttura. Per un nuovo
cliente cambiano testi, foto, colori, font e logo, non il codice.

Ogni push su `main` ricompila **tutti** i clienti e li pubblica su GitHub
Pages (`.github/workflows/pages.yml`), ognuno al suo indirizzo. L'indirizzo
radice è una pagina vuota: nessun cliente deve vedere le anteprime degli altri.

    https://andreagalanti91.github.io/agriturismi/<id>/       un cliente

Quello che finisce su `main` va online. Le anteprime sono `noindex`: i motori
di ricerca non le indicizzano.

Leggi questo file prima di toccare qualsiasi cosa. `docs/ARCHITETTURA.md` ha il
dettaglio, `docs/NUOVO-CLIENTE.md` la procedura di onboarding.

---

## La regola che tiene insieme tutto

**Nessun testo, immagine, numero di telefono, indirizzo o colore deve comparire
dentro `src/` o `app/`.**

Tutto ciò che si vede a schermo sta in `tenants/<id>/site.ts`. Se ti viene
chiesto di cambiare qualcosa di visibile, è quasi sempre quel file, non un
componente.

Se un dato serve in più punti (un numero di telefono, un link di prenotazione),
va scritto **una volta sola** in configurazione e letto da lì. Non duplicarlo:
al prossimo cambio se ne dimentica uno.

## Struttura

```
tenants/<id>/site.ts      contenuto del cliente — qui si lavora quasi sempre
tenants/<id>/theme.css    colori e font del cliente (font in tenants/<id>/fonts/)
tenants/_shared/          parti comuni a più clienti (informative di partenza)
tenants/_template/        scheletro per un nuovo cliente
public/tenants/<id>/      foto e video del cliente
src/config/types.ts       lo schema: cosa può cambiare da cliente a cliente
src/components/sections/  una sezione della homepage per file
src/styles/parts/         il CSS, in 23 blocchi
app/                      rotte Next, sottili
```

## Clienti attivi

| id | chi è | stato |
|---|---|---|
| `nerbona` | Fattoria Nerbona, Colle di Val d'Elsa | anteprima, contenuti e foto reali da nerbona.com |
| `piccolo-castello` | Hotel Il Piccolo Castello, Monteriggioni | proposta di redesign, contenuti da ilpiccolocastello.com |
| `mirandola` | Agriturismo La Mirandola, Volterra | proposta di redesign, contenuti da lamirandola.it |
| `casone` | B&B Fattoria Il Casone, Monteriggioni | proposta di redesign, contenuti da fattoriailcasone.it |
| `lornano` | Fattoria Lornano, Monteriggioni | proposta di redesign, contenuti da lornano.it |

Nessuno è ancora sul dominio del cliente. Nerbona è il riferimento più
completo: pagine interne (`pages`), sottomenù e alloggi raggruppati per
tipologia, con i singoli appartamenti uno per uno. Lornano mostra il
collegamento di prenotazione diverso per ogni alloggio (`bookingUrl`).

Prima di andare online su un dominio vero, per ogni cliente: CIN (manca a
Piccolo Castello, Casone e Lornano), prezzi e orari, informative, originali
delle foto ad alta risoluzione.

## Anteprime statiche della sola homepage

`static-previews/` contiene proposte veloci: solo la homepage, con il design
del tema WordPress di Nerbona (andreagalanti.it/nerbona). Ogni cliente è una
cartella con `content.json`, `theme.css`, `logo.svg`, `img/`, `fonts/`;
`python3 static-previews/build.py` genera le `index.html`. Le voci di menu
verso pagine non realizzate sono disabilitate. Schema in
`static-previews/README.md`. `build:pages` le pubblica accanto agli altri
clienti, a `/agriturismi/<id>/`.

Le cartelle con `dolcevita.json` usano invece il design del sito Dolcevita e si
generano con `python3 static-previews/build_dolcevita.py`: schema in
`static-previews/README-dolcevita.md`.

## Comandi

```bash
npm run dev                                   # sviluppo locale
SITE_ID=nerbona npm run dev                   # su un altro cliente

npm run validate                              # controlla tutti i clienti
SITE_ID=nerbona npm run validate              # uno solo

SITE_ID=nerbona SITE_URL=https://www.nerbona.com npm run build:static
SITE_ID=nerbona npm run demo:build            # anteprima su /demo/<id>
npm run build:all                             # tutti i clienti
DEMO_ORIGIN=https://x.github.io DEMO_PATH=/agriturismi npm run build:pages
                                              # tutte le anteprime, come su Pages

npm run new:tenant <slug>                     # crea un nuovo cliente
                                              # (poi registralo in src/config/index.ts)
SITE_ID=x npm run media:prepare               # converte le foto grezze in webp
SITE_ID=x npm run media:placeholders          # segnaposto per le foto mancanti
SITE_ID=x npm run media:scan                  # genera gli array gallery
```

**Lancia sempre `npm run validate` prima di dire che una modifica è finita.**
Controlla foto mancanti, TODO rimasti, traduzioni incomplete, ancore rotte,
formato di telefono ed email. È più affidabile di rileggere la configurazione.

## Cose su cui si sbaglia facilmente

**L'ordine dei file in `src/styles/site.css` è significativo.** Il CSS è
stratificato: alcune regole in coda sovrascrivono di proposito regole
precedenti. Spostare un `@import` cambia il risultato a schermo. Stile nuovo:
in fondo, o in un file importato per ultimo.

**`FillImage` e `PictureImage` non sono intercambiabili.** Le immagini usano
`fill`, quindi si distendono sull'antenato posizionato più vicino.
`PictureImage` aggiunge un wrapper `<picture>` e va usato **solo** nei quattro
contesti in cui il CSS lo posiziona: card e dettaglio del carosello, hero e
galleria della pagina sistemazione. Altrove rompe il layout.

**`BASE_PATH` quando il sito non sta nella radice del dominio.** Tutti i
collegamenti sono assoluti. Senza, le pagine cercano i file nella radice e si
vede solo testo senza stile.

**`SITE_URL` decide cosa dichiari ai motori di ricerca.** Da lì derivano
sitemap, robots, dati strutturati e anteprime social. Un'anteprima compilata
senza `SITE_URL` dichiara il dominio del cliente.

**Il CSS delle esperienze copre solo tre card** (`.exp-card-1/2/3`). Dalla
quarta in poi servono le regole in `src/styles/parts/09-experiences.css`.

**Oltre dodici sistemazioni** il carosello su desktop diventa lunghissimo da
scorrere. La validazione avvisa.

**Le pagine interne usano le stesse sezioni della homepage.** Una pagina nuova
si aggiunge in `pages` nel `site.ts` del cliente, non con una cartella in
`app/`. I collegamenti a pagine interne (`/servizi`) funzionano anche con
`BASE_PATH` perché passano da `SmartLink`: non scrivere `<a href="/...">` a
mano nei componenti.

## Aggiungere un tipo di sezione

1. descrivilo in `src/config/types.ts` e aggiungilo all'unione `Section`
2. scrivi il componente in `src/components/sections/`
3. aggiungi il caso nello `switch` di `src/components/HomePage.tsx`

Se salti il terzo passaggio il progetto non compila: lo `switch` ha un ramo che
assegna a `never`.

## Prima di pubblicare

- i testi di privacy e cookie policy vanno riletti e approvati dal cliente;
  quelli di partenza descrivono un sito senza cookie, senza moduli di contatto
  e senza servizi di terze parti
- il CIN va esposto per le strutture ricettive (non per i ristoranti)
- niente `TODO` residui: lo verifica `npm run validate`
