#!/usr/bin/env python3
"""
Genera le homepage di anteprima sul modello Dolcevita
(https://www.dolcevitatuscany.it/new/).

    python3 static-previews/build_dolcevita.py           # tutte
    python3 static-previews/build_dolcevita.py <id>      # una sola

Ogni cliente è una cartella con:
    <id>/dolcevita.json   testi, foto, recapiti (schema in README-dolcevita.md)
    <id>/img/*.webp       foto
Stile, comportamento, font e foto dei dintorni sono comuni: _assets/dolcevita/.
"""
import json
import math
import re
import sys
from html import escape
from pathlib import Path

ROOT = Path(__file__).resolve().parent
A = "../_assets/dolcevita"

# crema, sabbia, sabbia scura, inchiostro, testo tenue, accento, accento scuro,
# dettaglio, secondario, fondo scuro, velatura (rgb)
PALETTES = {
    "terra": ("#FAF4E8", "#F1E4CE", "#E6D2B3", "#2B1E16", "#5A4636", "#9C4A2A", "#7E3920", "#C99A4E", "#55603A", "#3A2418", "43,24,14"),
    "olivo": ("#F7F6EC", "#E7E8D3", "#D3D6B8", "#20261A", "#4A5240", "#56652F", "#434F24", "#B79A4B", "#8A5A35", "#283020", "26,32,18"),
    "vino": ("#FBF5F1", "#F0E1DA", "#E2CABF", "#2A1719", "#5C4343", "#7C2A3A", "#611F2C", "#C39A62", "#5F6440", "#35171D", "42,16,20"),
    "pietra": ("#F7F5F1", "#E8E3DA", "#D6CEC0", "#25231F", "#55504A", "#7A5638", "#5F422A", "#B8955F", "#59645C", "#2E2A25", "32,28,23"),
    "notte": ("#F6F6F3", "#E1E5E6", "#C9D1D4", "#18232C", "#46535D", "#2F5570", "#234257", "#C2A05E", "#6B6A45", "#1A2A36", "16,28,38"),
    "ocra": ("#FCF6E6", "#F5E6C0", "#EBD59C", "#2D2212", "#5E4E35", "#8A5A0F", "#6E470A", "#C98F2B", "#5C6236", "#3B2B12", "46,32,10"),
    "bosco": ("#F5F6F1", "#DFE7DC", "#C6D4C3", "#17241E", "#435349", "#2F6049", "#234A38", "#C09D5A", "#855B39", "#1B2F26", "15,30,23"),
    "rosa": ("#FCF5F1", "#F5E0D6", "#EBC9BA", "#2E1D1A", "#634A44", "#A04A3D", "#81392E", "#C9975B", "#5F6647", "#3D221D", "48,24,19"),
}
FONTS = {
    "fraunces": ('"Fraunces",Georgia,serif', '"Manrope",Arial,sans-serif', ""),
    "playfair": ('"Playfair Display",Georgia,serif', '"Figtree",Arial,sans-serif', "f-play"),
    "cormorant": ('"Cormorant Garamond",Georgia,serif', '"Mulish",Arial,sans-serif', "f-corm"),
    "newsreader": ('"Newsreader",Georgia,serif', '"DM Sans",Arial,sans-serif', "f-news"),
}
LUOGHI = [
    ("colle-val-delsa", "Colle di Val d'Elsa", 43.4226, 11.1268, "Borgo", "La città del cristallo: Colle Alta, il Museo del Cristallo e la suggestiva Via delle Volte."),
    ("casole-delsa", "Casole d'Elsa", 43.3410, 11.0460, "Borgo", "Borgo fortificato con la Rocca e terrazze panoramiche sulle colline della Val d'Elsa."),
    ("monteriggioni", "Monteriggioni", 43.3900, 11.2236, "Borgo", "Le mura del Duecento con le sue torri, citate da Dante. Tappa della Via Francigena."),
    ("san-gimignano", "San Gimignano", 43.4677, 11.0433, "UNESCO", "Le torri medievali, Piazza della Cisterna e la Vernaccia, bianco simbolo della città."),
    ("siena", "Siena", 43.3188, 11.3308, "Città d'arte", "Piazza del Campo, il Duomo e le contrade del Palio, il 2 luglio e il 16 agosto."),
    ("volterra", "Volterra", 43.4016, 10.8610, "Città etrusca", "Mura etrusche, il Teatro romano e le botteghe artigiane dell'alabastro."),
    ("chianti", "Chianti", 43.4697, 11.2887, "Vigneti", "Castellina e la Chiantigiana: colline di vigneti, castelli e cantine del Gallo Nero."),
    ("firenze", "Firenze", 43.7731, 11.2560, "Città d'arte", "Gli Uffizi, il Duomo di Brunelleschi e Ponte Vecchio, comodi anche in giornata."),
]

# Dove guardare quando la foto di repertorio viene tagliata: altezza del soggetto.
FUOCO = {
    "siena-campagna": 18, "sg-vigna": 18, "sg-fiori": 35, "siena-duomo": 20, "siena-alba": 28, "siena-lampione": 15,
    "siena-torre": 20, "sg-cisterna": 25, "siena-sera": 28, "crete-alba": 80, "crete-blu": 60, "sg-tramonto": 28,
    "siena-tetti": 25, "siena-verde": 38, "strada-bianca": 35, "sg-torri": 35,
}
# Lo stesso in orizzontale: conta sul telefono, dove di una foto larga resta un quarto.
FUOCO_X = {
    "brindisi": 11, "uva-nera": 77, "uva-bianca": 64, "vino": 80, "croissant": 22, "vassoio": 30, "camino": 36,
    "cena": 63, "olive-piatto": 60, "pomodori": 37, "vigna": 7, "lavanda": 84, "tende": 45, "caffe": 60, "nuoto": 72,
    "api": 39, "siena-sera": 27, "siena-tetti": 83, "siena-torre": 14, "siena-lampione": 46, "siena-mattina": 2,
    "sg-notte": 34,
}
PANORAMICHE = {"sg-largo", "siena-largo", "siena-mattina", "siena-nuvole"}


def rich(text):
    """Testo sicuro: *parola* diventa corsivo."""
    # la punteggiatura subito dopo resta attaccata al corsivo, così non va a capo da sola
    return re.sub(r"\*(.+?)\*([,.;:!?]?)", r"<em>\1\2</em>", escape(text or "", quote=False))


def img(site, name):
    if name.startswith(("luoghi/", "repertorio/", "video/")):
        if not (ROOT / "_assets/dolcevita" / f"{name}.webp").exists():
            raise SystemExit(f"{site['id']}: manca _assets/dolcevita/{name}.webp")
        return f"{A}/{name}.webp"
    if not (ROOT / site["id"] / "img" / f"{name}.webp").exists():
        raise SystemExit(f"{site['id']}: manca img/{name}.webp")
    return f"img/{name}.webp"


def focus(photo):
    """object-position della foto: il terzo elemento, se c'è, altrimenti le tabelle qui sopra."""
    name = photo[0].split("/")[-1]
    if len(photo) > 2:
        return f"object-position:{photo[2]}"
    if not photo[0].startswith(("repertorio/", "video/")) or not (name in FUOCO or name in FUOCO_X):
        return ""
    return f"object-position:{FUOCO_X.get(name, 50)}% {FUOCO.get(name, 50)}%"


def media(site, photo, eager=False):
    """Una foto, oppure un video di repertorio se il nome comincia con video/.
    Il video si scarica solo quando sta per comparire (script.js); prima, e per
    chi ha chiesto meno animazioni, resta il suo primo fotogramma."""
    src, alt = img(site, photo[0]), escape(photo[1])
    style = f' style="{focus(photo)}"' if focus(photo) else ""
    if photo[0].startswith("video/"):
        return f'<video muted loop playsinline preload="none" poster="{src}" data-src="{src[:-5]}.mp4" aria-label="{alt}"{style}></video>'
    return f'<img {"fetchpriority=" + chr(34) + "high" + chr(34) if eager else "loading=" + chr(34) + "lazy" + chr(34)} src="{src}" alt="{alt}"{style}>'


def figure(site, photo):
    return f'<figure>{media(site, photo)}</figure>'


def paragraphs(items):
    return "".join(f"<p>{rich(p)}</p>" for p in items)


def head(kicker, title, lead="", rail=""):
    nav = (
        f'<div class="rail-nav"><button type="button" data-rail="{rail}" data-dir="-1" aria-label="Precedenti">←</button>'
        f'<button type="button" data-rail="{rail}" data-dir="1" aria-label="Successivi">→</button></div>'
        if rail else ""
    )
    lead = f'<p class="lead rv">{rich(lead)}</p>' if lead else ""
    return f'<div class="rail-head"><div class="rv"><span class="eyebrow">{rich(kicker)}</span><h2>{rich(title)}</h2></div>{lead}{nav}</div>'


def duo(site, block, reverse, anchor):
    """Due foto e un testo; senza foto resta il solo testo, centrato."""
    photos = block.get("foto", [])
    ticks = "".join(f"<li>{rich(t)}</li>" for t in block.get("punti", []))
    ticks = f'<ul class="ticks">{ticks}</ul>' if ticks else ""
    intro = f'<div class="sh center rv"><span class="eyebrow">{rich(block["k"])}</span><h2>{rich(block["t"])}</h2></div>'
    top = "" if anchor == "casa" else ' style="padding-top:0"'
    if not photos:
        return f'<section id="{anchor}"{top}><div class="wrap">{intro}<div class="testo rv">{paragraphs(block["p"])}</div></div></section>'
    one = " duo--1" if len(photos) == 1 else ""
    cta = block.get("cta")
    cta = f'<a href="{cta[1]}" class="btn btn--arrow">{rich(cta[0])} <i>→</i></a>' if cta else ""
    return (
        f'<section id="{anchor}"{top}><div class="wrap">{intro}<div class="duo-block{" duo-block--rev" if reverse else ""}">'
        f'<div class="duo-text rv">{paragraphs(block["p"])}{ticks}{cta}</div>'
        f'<div class="duo rv{one}">{"".join(figure(site, p) for p in photos)}</div></div></div></section>'
    )


def rail(site, block):
    n = len(block["items"])
    wide = block.get("largo")  # foto larghe con una scritta sopra: il nome va sotto
    cards = ""
    for it in block["items"]:
        name = f'<h3>{rich(it["nome"])}</h3>' if wide else f'<span class="house__name on-img">{rich(it["nome"])}</span>'
        cat = f'<span class="house__cat">{rich(it["cat"])}</span>' if it.get("cat") else ""
        specs = f'<div class="house__specs">{rich(it["specs"])}</div>' if it.get("specs") else ""
        cards += (
            f'<a class="house rv" href="#prenota" data-open="booking" aria-label="Richiedi {escape(it["nome"])}">'
            f'<div class="house__img"><img loading="lazy" src="{img(site, it["foto"])}" alt="{escape(it.get("alt") or it["nome"])}"><div class="shade"></div>'
            f'{cat}{"" if wide else name}</div>'
            f'<div class="house__body">{name if wide else ""}{specs}<p>{rich(it["p"])}</p><span class="tlink">Richiedi disponibilità →</span></div></a>'
        )
    return (
        f'<section id="alloggi" style="padding-top:0"><div class="wrap">'
        f'{head(block["k"], block["t"], block.get("lead", ""), "rail" if n > 4 and not wide else "")}'
        f'<div class="rail rail--{"largo" if wide else f"n{min(n, 4)}"}" id="rail">{cards}</div></div></section>'
    )


def feature(site, block):
    inset = block.get("inset")
    side = f'<div class="feature__inset rv">{media(site, inset)}</div>' if inset else ""
    return (
        f'<section class="feature" id="evidenza" style="padding-top:0"><div class="feature__frame{"" if inset else " feature__frame--solo"}">'
        f'{media(site, block["foto"])}<div class="shade shade--side"></div>'
        f'<div class="feature__text on-img rv"><span class="eyebrow">{rich(block["k"])}</span><h2>{rich(block["t"])}</h2><p>{rich(block["p"])}</p>'
        f'<a href="#prenota" class="btn btn--arrow" data-open="booking">Chiedi disponibilità <i>→</i></a></div>{side}</div></section>'
    )


def about(site, block):
    return (
        f'<section id="chi-siamo"><div class="wrap split"><figure class="rv">{media(site, block["foto"])}</figure>'
        f'<div class="rv"><span class="eyebrow">{rich(block["k"])}</span><h2>{rich(block["t"])}</h2>{paragraphs(block["p"])}</div></div></section>'
    )


def services(block):
    items = block["items"]
    cards = "".join(
        f'<div class="serv__c rv"><span>{rich(tag)}</span><h3>{rich(title)}</h3><p>{rich(text)}</p></div>' for tag, title, text in items
    )
    three = " serv--3" if len(items) in (3, 5, 6) else ""
    return (
        f'<section id="servizi" style="padding-top:0"><div class="wrap">{head(block["k"], block["t"], block.get("lead", ""))}'
        f'<div class="serv{three}">{cards}</div></div></section>'
    )


def gallery(site, photos):
    return (
        f'<section id="foto" style="padding-top:0"><div class="wrap">{head("Galleria", "Uno sguardo *da vicino*")}'
        f'<div class="gal gal--{len(photos)} rv">{"".join(figure(site, p) for p in photos)}</div></div></section>'
    )


def scene(site, block):
    """Il quadro che si allarga a tutto schermo mentre si scorre."""
    low = " scena--basso" if block["foto"][0] == "video/cavallo-nebbia" else ""  # il cavallo sta al centro
    return (
        f'<section class="scena{low}" id="scena"><div class="scena__pin"><div class="scena__frame">{media(site, block["foto"])}<div class="shade"></div>'
        f'<div class="scena__text on-img"><h2 data-parole>{rich(block["t"])}</h2><p>{rich(block["p"])}</p></div></div></div></section>'
    )


def distance(lat, lng, place):
    x = math.radians(place[3] - lng) * math.cos(math.radians((place[2] + lat) / 2))
    y = math.radians(place[2] - lat)
    return 6371 * math.hypot(x, y)


def around(site):
    """I dintorni più vicini, con la distanza in linea d'aria."""
    ranked = sorted((distance(site["lat"], site["lng"], p), p) for p in LUOGHI)
    here = site["comune"].lower()
    ranked = [(d, p) for d, p in ranked if p[1].lower() != here][:4]
    cards = "".join(
        f'<article class="place rv"><div class="place__img"><img loading="lazy" src="{A}/luoghi/{p[0]}.webp" alt="{escape(p[1])}">'
        f'<span class="place__km">{max(1, round(d))} km</span></div><h3>{escape(p[1], quote=False)}</h3>'
        f'<div class="place__meta">{escape(p[4], quote=False)}</div><p>{escape(p[5], quote=False)}</p></article>'
        for d, p in ranked
    )
    pano = site.get("panorama")
    lead = "Borghi medievali, città d’arte e vigneti. Distanze indicative in linea d’aria."
    if pano:
        return (
            f'<section class="pano" id="dintorni"><div class="pano__frame"><img loading="lazy" src="{img(site, pano["foto"][0])}" alt="{escape(pano["foto"][1])}" style="--w:{1.45 if pano["foto"][0].split("/")[-1] in PANORAMICHE else 1.2};{focus(pano["foto"])}"><div class="shade"></div>'
            f'<div class="pano__text on-img rv"><span class="eyebrow">Dintorni</span><h2>{rich(pano["t"])}</h2><p>{lead}</p></div></div></section>'
            f'<section class="places-sec places-sec--pano"><div class="wrap"><div class="places places--4">{cards}</div></div></section>'
        )
    title = site.get("dintorni") or "Al centro della *Toscana più bella*"
    return (
        f'<section class="places-sec" id="dintorni"><div class="wrap">'
        f'{head("Dintorni", title, lead)}'
        f'<div class="places places--4">{cards}</div></div></section>'
    )


def page(site):
    c = site["contatti"]
    pal = PALETTES[site["palette"]]
    display, body, cls = FONTS[site["font"]]
    names = ["cream", "sand", "sand-dk", "ink", "muted", "terra", "terra-dk", "ochre", "olive", "earth", "velo"]
    variables = ";".join(f"--{k}:{v}" for k, v in zip(names, pal))
    nome = escape(site["nome"], quote=False)
    full = f'{site["tipo"]} {site["nome"]}' if site.get("tipo") and site["tipo"].lower() not in site["nome"].lower() else site["nome"]

    menu = [("#casa", site["casa"]["k"])]
    body_html = duo(site, site["casa"], False, "casa")
    if site.get("scena"):
        body_html += scene(site, site["scena"])
    if site.get("esperienza"):
        body_html += duo(site, site["esperienza"], True, "esperienza")
        menu.append(("#esperienza", site["esperienza"]["k"]))
    if site.get("alloggi"):
        body_html += rail(site, site["alloggi"])
        menu.append(("#alloggi", site["alloggi"]["k"]))
    if site.get("evidenza"):
        body_html += feature(site, site["evidenza"])
        menu.append(("#evidenza", site["evidenza"]["k"]))
    if site.get("chi"):
        body_html += about(site, site["chi"])
        menu.append(("#chi-siamo", site["chi"]["k"]))
    elif site.get("evidenza"):
        body_html += '<div style="height:clamp(80px,10vw,150px)"></div>'
    if site.get("servizi"):
        body_html += services(site["servizi"])
        menu.append(("#servizi", site["servizi"]["k"]))
    if site.get("galleria"):
        body_html += gallery(site, site["galleria"])
        menu.append(("#foto", "Galleria"))
    body_html += around(site)
    menu += [("#dintorni", "Dintorni"), ("#contatti", "Contatti")]

    links = []
    if c.get("tel"):
        links.append((f'tel:{c["tel"]}', c.get("tel_testo") or c["tel"]))
    if c.get("wa"):
        links.append((f'https://wa.me/{c["wa"]}', "WhatsApp"))
    if c.get("email"):
        links.append((f'mailto:{c["email"]}', c["email"]))
    buttons = "".join(f'<a class="btn" href="{escape(h)}">{escape(t)}</a>' for h, t in links)
    contact_list = "".join(f'<li><a href="{escape(h)}">{escape(t)}</a></li>' for h, t in links)
    social = "".join(f'<li><a href="{escape(h)}" target="_blank" rel="noopener">{escape(t)}</a></li>' for t, h in site.get("social", []))
    social = f'<div><h4>Seguici</h4><ul>{social}</ul></div>' if social else "<div></div>"
    nav = "".join(f'<a href="{h}" data-close>{rich(t)}</a>' for h, t in menu)
    foot_nav = "".join(f'<li><a href="{h}">{rich(t)}</a></li>' for h, t in menu[:-1])
    address = "<br>".join(escape(x, quote=False) for x in c["indirizzo"])
    legal = " · ".join(x for x in [f"© 2026 {nome}", f'CIN {site["cin"]}' if site.get("cin") else "", f'P.IVA {site["piva"]}' if site.get("piva") else ""] if x)
    online = (
        f'<a class="tlink" href="{escape(c["booking"])}" target="_blank" rel="noopener">Prenota online →</a>' if c.get("booking") else ""
    )
    opts = lambda a, b, s: "".join(f'<option{" selected" if i == s else ""}>{i}</option>' for i in range(a, b))
    closing = media(site, [site["chiusura"]["foto"], ""])
    stock = re.search(r"dolcevita/(video|repertorio|luoghi/[a-z-]+-g)", body_html + closing + media(site, site["hero"]["foto"]))
    credits = "Video e alcune foto sono di repertorio, a titolo di esempio: crediti" if stock else "Crediti foto dei dintorni"
    center = " hero--c" if site["hero"].get("centro") else ""
    return f"""<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<title>{escape(full, quote=False)} | {escape(site["comune"], quote=False)}</title>
<meta name="description" content="{escape(site["hero"]["p"])}">
<meta name="theme-color" content="{pal[0]}">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Ccircle cx='16' cy='16' r='16' fill='%23{pal[5][1:]}'/%3E%3C/svg%3E">
<link rel="stylesheet" href="{A}/style.css">
<style>:root{{{variables};--white:#fff;--focus:{pal[5]};--line:rgba({pal[10]},.16);--pill:{pal[1]}f0;--ring:{pal[0]}e6;--radius:22px;--radius-sm:14px;--pad:max(16px,4vw);--display:{display};--body:{body}}}</style>
</head>
<body class="no-js {cls}">
<a class="sr" href="#main">Vai al contenuto</a>
<header class="pill">
  <button type="button" data-open="menu" aria-controls="menu" aria-expanded="false"><svg width="18" height="10" viewBox="0 0 18 10" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M0 1h18M0 9h12"/></svg>Menu</button>
  <a href="#top" class="mark" aria-label="{escape(site["nome"])}, torna all'inizio">{escape(site["sigla"])}</a>
  <a href="#prenota" class="book" data-open="booking">Prenota</a>
</header>
<div class="overlay" data-close></div>
<aside class="menu" id="menu" aria-label="Menu principale" data-lenis-prevent>
  <div class="menu__top"><span class="brand">{nome}</span><button class="x" type="button" data-close aria-label="Chiudi menu">×</button></div>
  <nav><a href="#top" data-close aria-current="page">Home</a>{nav}</nav>
  <div class="menu__bottom"><span>{escape(site["comune"], quote=False)}</span></div>
</aside>
<main id="main"><span id="top"></span>
<section class="hero{center}" aria-label="Benvenuti"><div class="hero__frame">
  {media(site, site["hero"]["foto"], True)}<div class="shade"></div>
  <div class="hero__content on-img"><span class="eyebrow">{escape(full, quote=False)}</span><h1 data-parole>{rich(site["hero"]["t"])}</h1>
  <div class="hero__row"><p>{rich(site["hero"]["p"])}</p><a href="#prenota" class="btn btn--primary btn--ring" data-open="booking">Prenota</a></div></div>
</div></section>
{body_html}
<section class="closing" id="contatti"><div class="closing__box">{closing}<div class="shade"></div>
  <div class="closing__inner on-img rv"><span class="eyebrow" style="justify-content:center">Prenota diretto</span>
  <h2 style="max-width:18ch;margin:0 auto">{rich(site["chiusura"]["t"])}</h2><p>{rich(site["chiusura"]["p"])}</p>
  <a href="#prenota" class="btn btn--primary btn--ring" data-open="booking">Richiedi disponibilità</a><div class="contatti">{buttons}</div></div></div></section>
</main>
<footer><div class="wrap"><div class="foot">
  <div><div class="brand">{nome}</div><address>{address}</address></div>
  <div><h4>Contatti</h4><ul>{contact_list}</ul></div>
  <div><h4>Scopri</h4><ul>{foot_nav}</ul></div>{social}</div>
  <div class="foot__bottom"><span>{legal}</span><span><a href="{A}/crediti.html">{credits}</a></span>
  <span class="nota">Anteprima dimostrativa di un nuovo sito, realizzata da Andrea Galanti. Non è il sito ufficiale della struttura.</span></div>
</div></footer>
<div class="float-cta"><a href="#prenota" class="btn btn--primary btn--ring" data-open="booking">Prenota</a></div>
<div class="modal" id="booking" role="dialog" aria-modal="true" aria-labelledby="bookTitle" data-lenis-prevent>
  <div class="modal__head"><div><h2 id="bookTitle">Richiedi <em>disponibilità</em></h2><p class="hd">Scegliete le date: la richiesta si apre già scritta, pronta da inviare.</p></div>
  <button class="x" type="button" data-close aria-label="Chiudi">×</button></div>
  <form id="req" data-nome="{escape(site["nome"])}" data-wa="{c.get("wa", "")}" data-mail="{c.get("email", "")}" data-tel="{c.get("tel", "")}">
    <div class="row2"><label class="field" for="dIn"><span>Arrivo</span><input type="date" id="dIn" required></label><label class="field" for="dOut"><span>Partenza</span><input type="date" id="dOut" required></label></div>
    <div class="row2"><label class="field" for="dAd"><span>Adulti</span><select id="dAd" name="adulti">{opts(1, 11, 2)}</select></label><label class="field" for="dCh"><span>Bambini</span><select id="dCh" name="bambini">{opts(0, 6, 0)}</select></label></div>
    <button class="btn btn--primary" type="submit">Invia la richiesta</button>
  </form>{online}
</div>
<script src="{A}/lenis.min.js"></script><script src="{A}/script.js"></script>
</body>
</html>
"""


def main():
    slugs = sys.argv[1:] or sorted(p.parent.name for p in ROOT.glob("*/dolcevita.json"))
    for slug in slugs:
        folder = ROOT / slug
        site = json.loads((folder / "dolcevita.json").read_text(encoding="utf-8"))
        site["id"] = slug
        (folder / "index.html").write_text(page(site), encoding="utf-8")
    print(f"Generate {len(slugs)} homepage")


if __name__ == "__main__":
    main()
