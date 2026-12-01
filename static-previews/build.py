#!/usr/bin/env python3
"""
ANTEPRIME STATICHE DELLA SOLA HOMEPAGE
======================================

Ogni cartella qui accanto (tranne quelle che iniziano con "_") è un cliente:

    <id>/content.json   testi, foto, recapiti (schema in README.md)
    <id>/theme.css      colori e font del cliente
    <id>/logo.svg       logo chiaro, per fondi scuri
    <id>/img/           foto in webp
    <id>/fonts/         font del cliente (woff2)

    python3 static-previews/build.py            tutti i clienti
    python3 static-previews/build.py bellavista uno solo

Scrive <id>/index.html con lo stesso markup del tema WordPress di Nerbona
(andreagalanti.it/nerbona), quindi con il suo stile (_assets/preview.css) e
il suo comportamento (_assets/preview.js). Tutti i percorsi sono relativi:
la cartella funziona su GitHub Pages come su qualsiasi hosting.

Le voci di menu e i link verso pagine che l'anteprima non ha (alloggi,
servizi...) restano visibili ma disabilitati: classe "is-disabled", niente
href, aria-disabled.
"""

import html
import json
import math
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent

# --------------------------------------------------------------------------
# Icone (le stesse del tema)
# --------------------------------------------------------------------------

_SVG = ('<svg class="nb-icon" viewBox="0 0 24 24" width="24" height="24" fill="none" '
        'stroke="currentColor" stroke-width="1.5" stroke-linecap="round" '
        'stroke-linejoin="round" aria-hidden="true" focusable="false">{}</svg>')
ICON = {
    "phone": _SVG.format('<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2"/>'),
    "mail": _SVG.format('<path d="M3 6h18v12H3zM3 7l9 6 9-6"/>'),
    "calendar": _SVG.format('<path d="M4 6h16v14H4zM4 10h16M8 3v4M16 3v4"/>'),
    "arrow": _SVG.format('<path d="M5 12h14M13 6l6 6-6 6"/>'),
    "back": _SVG.format('<path d="M19 12H5M11 6l-6 6 6 6"/>'),
    "plus": _SVG.format('<path d="M12 5v14M5 12h14"/>'),
    "star": _SVG.format('<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>'),
    "whatsapp": _SVG.format('<path d="M4 20l1.3-4A8 8 0 1112 20a8 8 0 01-4-1.1L4 20z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 1a4 4 0 01-2-2l1-1-1-2L9 9.5z"/>'),
}
DISABLED_TITLE = "Pagina disponibile nel sito completo"


def e(text):
    """Testo sicuro per l'HTML."""
    return html.escape(str(text or ""), quote=True)


def rich(text):
    """Testo con a capo (\\n -> <br>) e *corsivo* -> <em>."""
    out = e(text).replace("\n", "<br>")
    parts = out.split("*")
    for i in range(1, len(parts), 2):
        parts[i] = "<em>" + parts[i] + "</em>"
    return "".join(parts)


def link_attrs(href):
    """Attributi di un collegamento; senza href il link è disabilitato."""
    if not href:
        return ' aria-disabled="true" title="%s"' % DISABLED_TITLE, " is-disabled"
    ext = href.startswith("http")
    return ' href="%s"%s' % (e(href), ' target="_blank" rel="noopener"' if ext else ""), ""


def kicker(text, extra=""):
    if not text:
        return ""
    return '<p class="nb-kicker%s">%s</p>' % (extra, e(text))


def img(src, alt="", cls="", eager=False):
    if not src:
        return ""
    load = ' fetchpriority="high" decoding="async"' if eager else ' loading="lazy" decoding="async"'
    c = ' class="%s"' % cls if cls else ""
    return '<img%s src="%s" alt="%s"%s>' % (c, e(src), e(alt), load)


# --------------------------------------------------------------------------
# Mappa dei dintorni (stessa geometria del sito Next: radice quadrata)
# --------------------------------------------------------------------------

def km_between(a, b):
    rad = math.pi / 180
    dlat = (b[0] - a[0]) * rad
    dlng = (b[1] - a[1]) * rad
    h = math.sin(dlat / 2) ** 2 + math.cos(a[0] * rad) * math.cos(b[0] * rad) * math.sin(dlng / 2) ** 2
    return 2 * 6371 * math.asin(math.sqrt(h))


def map_svg(home, stops, rings, label):
    max_r = 40
    max_km = max([km_between(home, (s["lat"], s["lng"])) for s in stops] + [1])
    radius = lambda km: math.sqrt(min(km, max_km) / max_km) * max_r
    lng_scale = math.cos(home[0] * math.pi / 180)
    out = ['<svg viewBox="0 0 100 100" aria-hidden="true" focusable="false">']
    for v in (20, 40, 60, 80):
        out.append('<line class="nb-map__grid" x1="%d" y1="0" x2="%d" y2="100"/>' % (v, v))
        out.append('<line class="nb-map__grid" x1="0" y1="%d" x2="100" y2="%d"/>' % (v, v))
    for km in rings:
        r = radius(km)
        out.append('<circle class="nb-map__ring" cx="50" cy="50" r="%.2f"/>' % r)
        out.append('<text class="nb-map__ring-label" x="50" y="%.2f">%s km</text>' % (50 + r - 0.8, e(km)))
    placed = []
    for i, s in enumerate(stops):
        dx = (s["lng"] - home[1]) * lng_scale
        dy = home[0] - s["lat"]
        ang = math.atan2(dy, dx)
        r = radius(km_between(home, (s["lat"], s["lng"])))
        x, y = 50 + math.cos(ang) * r, 50 + math.sin(ang) * r
        side = "start" if x >= 50 else "end"
        if x > 74:
            side = "end"
        if x < 26:
            side = "start"
        placed.append({"i": i, "x": x, "y": y, "side": side, "ly": y, "name": s.get("short") or s["name"]})
    for side in ("start", "end"):
        col = sorted([p for p in placed if p["side"] == side], key=lambda p: p["ly"])
        for k in range(1, len(col)):
            if col[k]["ly"] < col[k - 1]["ly"] + 5:
                col[k]["ly"] = col[k - 1]["ly"] + 5
    for p in placed:
        tx = p["x"] + 2 if p["side"] == "start" else p["x"] - 2
        out.append('<g class="nb-map__place" data-place="%d">' % p["i"])
        out.append('<line class="nb-map__route" x1="50" y1="50" x2="%.2f" y2="%.2f"/>' % (p["x"], p["y"]))
        if abs(p["ly"] - p["y"]) > 0.5:
            out.append('<line class="nb-map__leader" x1="%.2f" y1="%.2f" x2="%.2f" y2="%.2f"/>' % (p["x"], p["y"], p["x"] + (1.2 if p["side"] == "start" else -1.2), p["ly"] - 0.8))
        out.append('<circle class="nb-map__dot" cx="%.2f" cy="%.2f" r="1"/>' % (p["x"], p["y"]))
        out.append('<text class="nb-map__label" text-anchor="%s" x="%.2f" y="%.2f">%s</text>' % (p["side"], tx, p["ly"], e(p["name"])))
        out.append("</g>")
    out.append('<circle class="nb-map__home-halo" cx="50" cy="50" r="3.2"/>'
               '<circle class="nb-map__home" cx="50" cy="50" r="1.4"/>'
               '<text class="nb-map__home-label" x="50" y="56" text-anchor="middle">%s</text>' % e(label))
    out.append("</svg>")
    return "\n".join(out)


# --------------------------------------------------------------------------
# Sezioni
# --------------------------------------------------------------------------

def brand_html(b, cls):
    """Logo del cliente. "wordmark": il logo contiene già il nome, quindi si
    mostra da solo (il nome resta per i lettori di schermo). "icon": logo
    quadrato accanto al nome."""
    logo = b.get("logo", "logo.svg")
    name = "<small>%s</small><em>%s</em>" % (e(b.get("prefix")), e(b["name"]))
    if b.get("logo_mode") == "wordmark":
        return '<img class="%s__wordmark" src="%s" alt="%s %s">' % (cls, e(logo), e(b.get("prefix")), e(b["name"]))
    tag = "span" if cls == "nb-brand" else "p"
    return '<img src="%s" alt="" width="44" height="44"><%s>%s</%s>' % (e(logo), tag, name, tag)


def header(c):
    b = c["brand"]
    items = []
    for item in c.get("nav", []):
        kids = item.get("children") or []
        attrs, dis = link_attrs(item.get("href"))
        if kids:
            sub = "".join(
                '<li class="menu-item"><a class="%s"%s>%s</a></li>' % (
                    link_attrs(k.get("href"))[1].strip(), link_attrs(k.get("href"))[0], e(k["label"]))
                for k in kids)
            items.append('<li class="menu-item menu-item-has-children"><a href="#">%s</a>'
                         '<ul class="sub-menu">%s</ul></li>' % (e(item["label"]), sub))
        else:
            items.append('<li class="menu-item"><a class="%s"%s>%s</a></li>' % (dis.strip(), attrs, e(item["label"])))
    ct = c["contact"]
    extra = ""
    if ct.get("phone"):
        extra += '<a href="tel:%s">%s%s</a>' % (e(ct["phone"]), ICON["phone"], e(ct.get("phone_display") or ct["phone"]))
    if ct.get("email"):
        extra += '<a href="mailto:%s">%s%s</a>' % (e(ct["email"]), ICON["mail"], e(ct["email"]))
    book = ""
    if c.get("booking", {}).get("url"):
        book = '<a class="nb-btn nb-btn--outline nb-header__book" href="%s" target="_blank" rel="noopener">%s</a>' % (
            e(c["booking"]["url"]), e(c["booking"].get("label", "Prenota")))
    lang = ('<ul class="nb-lang" aria-label="Lingua"><li><a aria-current="true" title="Italiano">IT</a></li>'
            '<li><a class="is-disabled" aria-disabled="true" title="%s">EN</a></li></ul>' % DISABLED_TITLE)
    return f"""<a class="nb-skip" href="#contenuto">Vai al contenuto</a>
<header class="nb-header" data-header>
<div class="nb-header__bar">
<a class="nb-brand{' nb-brand--wordmark' if b.get('logo_mode') == 'wordmark' else ''}" href="./" rel="home">{brand_html(b, 'nb-brand')}</a>
<nav class="nb-nav" id="nb-nav" aria-label="Menu principale">
<ul class="nb-nav__list">{''.join(items)}</ul>
<div class="nb-nav__extra">{extra}</div>
</nav>
<div class="nb-header__actions">{lang}{book}
<button class="nb-burger" type="button" aria-controls="nb-nav" aria-expanded="false" data-burger><span class="screen-reader-text">Menu</span><i></i><i></i></button>
</div>
</div>
</header>"""


def hero(c):
    h = c["hero"]
    labels = "".join("<span>%s</span>" % e(x) for x in h.get("label", []))
    cta = ""
    if h.get("cta"):
        attrs, dis = link_attrs(h["cta"].get("href"))
        cta = '<a class="nb-hero__cta%s"%s><span>%s</span><i>%s</i></a>' % (dis, attrs, e(h["cta"]["label"]), ICON["arrow"])
    pillars = "".join("<li>%s</li>" % e(p) for p in h.get("pillars", []))
    return f"""<section id="home" class="nb-hero">
<div class="nb-hero__media" aria-hidden="true">{img(h['image'], '', 'nb-hero__poster', eager=True)}<span class="nb-hero__shade"></span></div>
<div class="nb-hero__inner nb-wrap">
<p class="nb-hero__label nb-reveal">{labels}</p>
<h1 class="nb-hero__title nb-reveal">{rich(h['title'])}</h1>
<div class="nb-hero__foot nb-reveal"><p class="nb-hero__intro">{e(h.get('intro'))}</p>{cta}</div>
{'<ul class="nb-hero__pillars nb-reveal">' + pillars + '</ul>' if pillars else ''}
</div>
</section>"""


def story(c):
    s = c.get("story")
    if not s:
        return ""
    aerial = ""
    if s.get("aerial"):
        a = s["aerial"]
        aerial = '<figure class="nb-story__aerial nb-reveal">%s%s</figure>' % (
            img(a["src"], a.get("alt")), "<figcaption>%s</figcaption>" % e(a["caption"]) if a.get("caption") else "")
    m = s["main"]
    paras = "".join("<p>%s</p>" % e(p) for p in s.get("text", []))
    return f"""<section id="storia" class="nb-story nb-dark">
<span class="nb-story__ghost" aria-hidden="true">{e(s.get('ghost'))}</span>
<div class="nb-wrap nb-story__grid">
<header class="nb-story__head nb-reveal"><p class="nb-kicker"><b>{e(s.get('number', '01'))}</b>{e(s.get('kicker'))}</p><h2 class="nb-display">{rich(s['title'])}</h2></header>
<figure class="nb-story__main nb-reveal">{img(m['src'], m.get('alt'))}{'<figcaption>' + e(m['caption']) + '</figcaption>' if m.get('caption') else ''}</figure>
{aerial}
<div class="nb-story__text nb-reveal">{kicker(s.get('subkicker'), ' nb-kicker--plain')}{paras}</div>
</div>
</section>"""


def stays(c):
    """Alloggi: lo stesso carosello dei servizi, uno per scheda. Ogni slide
    ha un pulsante vero: prenotazione, oppure WhatsApp o email."""
    s = c.get("stays")
    if not s:
        return ""
    tabs = s["tabs"]
    multi = len(tabs) > 1
    book = c.get("booking", {}).get("url") or wa_url(c) or ("mailto:" + c["contact"]["email"] if c["contact"].get("email") else "")
    book_label = c.get("booking", {}).get("cta") or ("Verifica disponibilità" if c.get("booking", {}).get("url") else "Chiedi disponibilità")
    ext = ' target="_blank" rel="noopener"' if book.startswith("http") else ""
    out = ['<section id="alloggi" class="nb-stays nb-stays--carousel"%s><div class="nb-wrap">' % (" data-tabs" if multi else "")]
    out.append('<header class="nb-head nb-head--center nb-reveal">%s<h2 class="nb-title nb-title--caps">%s</h2>%s</header>' % (
        kicker(s.get("kicker"), " nb-kicker--center"), rich(s["title"]), '<p class="nb-lead">%s</p>' % e(s["lead"]) if s.get("lead") else ""))
    if multi:
        out.append('<div class="nb-tabs nb-reveal" role="tablist">')
        for i, t in enumerate(tabs):
            out.append('<button type="button" role="tab" class="nb-tabs__tab" id="nb-tab-%d" aria-controls="nb-panel-%d" aria-selected="%s" tabindex="%d">%s</button>' % (
                i, i, "true" if i == 0 else "false", 0 if i == 0 else -1, e(t["label"])))
        out.append("</div>")
    out.append("</div>")
    for i, t in enumerate(tabs):
        role = ' role="tabpanel" id="nb-panel-%d" aria-labelledby="nb-tab-%d"%s' % (i, i, " hidden" if i else "") if multi else ""
        out.append('<div class="nb-stays__panel"%s>' % role)
        if t.get("intro"):
            out.append('<p class="nb-wrap nb-stays__intro">%s</p>' % e(t["intro"]))
        items = t["items"]
        n = len(items)
        slides = []
        for k, it in enumerate(items):
            details = [d for d in (it.get("guests"),) if d] + list(it.get("details", []))
            det = "".join("<li>%s</li>" % e(d) for d in details)
            btn = '<a class="nb-btn nb-btn--ochre nb-slide__cta" href="%s"%s>%s%s</a>' % (e(book), ext, ICON["calendar"], e(book_label)) if book else ""
            slides.append(
                '<li class="nb-slide" aria-roledescription="slide" aria-label="%d / %d"><div class="nb-slide__img">%s</div>'
                '<div class="nb-slide__body">%s<h3 class="nb-slide__title">%s</h3>%s%s%s</div></li>' % (
                    k + 1, n, img(it["image"], it.get("alt")), kicker(it.get("meta"), " nb-kicker--center"), e(it["name"]),
                    '<p class="nb-slide__text">%s</p>' % e(it["text"]) if it.get("text") else "",
                    '<ul class="nb-slide__details">' + det + "</ul>" if det else "", btn))
        nav = ""
        if n > 1:
            nav = ('<div class="nb-wrap nb-carousel__nav"><span class="nb-carousel__count"><b data-current>01</b> / %02d</span>'
                   '<span class="nb-carousel__bar" aria-hidden="true"><i data-progress></i></span>'
                   '<button type="button" class="nb-round" data-prev aria-label="Precedente">%s</button>'
                   '<button type="button" class="nb-round" data-next aria-label="Successivo">%s</button></div>') % (n, ICON["back"], ICON["arrow"])
        out.append('<div class="nb-carousel" data-carousel><ul class="nb-carousel__track" tabindex="0" aria-label="%s">%s</ul>%s</div>' % (
            e(t.get("label") or s.get("kicker")), "".join(slides), nav))
        out.append("</div>")
    out.append("</section>")
    return "\n".join(out)


def features(c):
    out = []
    for i, f in enumerate(c.get("features", [])):
        side = f.get("side") or ("left" if i % 2 == 0 else "right")
        btn = ""
        if f.get("cta"):
            attrs, dis = link_attrs(f["cta"].get("href"))
            btn = '<a class="nb-btn nb-btn--ochre%s"%s>%s</a>' % (dis, attrs, e(f["cta"]["label"]))
        out.append(f"""<section id="{e(f.get('id', 'evidenza-%d' % (i + 1)))}" class="nb-feature nb-feature--{side}">
<div class="nb-feature__img" data-parallax>{img(f['image'], f.get('alt'))}</div>
<div class="nb-wrap nb-feature__inner"><div class="nb-feature__box nb-reveal">{kicker(f.get('kicker'))}<h2 class="nb-title">{rich(f['title'])}</h2><p>{e(f.get('text'))}</p>{btn}</div></div>
</section>""")
    return "\n".join(out)


def services(c):
    s = c.get("services")
    if not s:
        return ""
    slides = s.get("slides", [])
    n = len(slides)
    li = []
    for i, sl in enumerate(slides):
        det = "".join("<li>%s</li>" % e(d) for d in sl.get("details", []))
        li.append(
            '<li class="nb-slide" aria-roledescription="slide" aria-label="%d / %d"><div class="nb-slide__img">%s</div>'
            '<div class="nb-slide__body">%s<h3 class="nb-slide__title">%s</h3><p class="nb-slide__text">%s</p>%s</div></li>' % (
                i + 1, n, img(sl["image"], sl.get("alt")), kicker(sl.get("kicker"), " nb-kicker--center"), e(sl["title"]),
                e(sl.get("text")), '<ul class="nb-slide__details">' + det + "</ul>" if det else ""))
    carousel = ""
    if slides:
        carousel = f"""<div class="nb-carousel" data-carousel>
<ul class="nb-carousel__track" tabindex="0" aria-label="{e(s.get('kicker'))}">{''.join(li)}</ul>
<div class="nb-wrap nb-carousel__nav"><span class="nb-carousel__count"><b data-current>01</b> / {n:02d}</span><span class="nb-carousel__bar" aria-hidden="true"><i data-progress></i></span>
<button type="button" class="nb-round" data-prev aria-label="Precedente">{ICON['back']}</button><button type="button" class="nb-round" data-next aria-label="Successivo">{ICON['arrow']}</button></div>
</div>"""
    info = ""
    if s.get("info"):
        inf = s["info"]
        rows = "".join(
            '<details class="nb-accordion__item"><summary><span class="nb-accordion__label">%s</span><span class="nb-accordion__value">%s</span>'
            '<i aria-hidden="true">%s</i></summary><div class="nb-accordion__body"><p>%s</p></div></details>' % (
                e(r["label"]), e(r.get("value")), ICON["plus"], e(r.get("text"))) for r in inf["items"])
        info = f"""<div class="nb-wrap nb-info">
<div class="nb-info__head nb-reveal"><h3 class="nb-title">{e(inf.get('title', 'Info e dettagli'))}</h3><p>{e(inf.get('text'))}</p>
<a class="nb-btn nb-btn--line is-disabled" aria-disabled="true" title="{DISABLED_TITLE}">{e(inf.get('link_label', 'Tutti i servizi'))} {ICON['arrow']}</a></div>
<div class="nb-accordion nb-reveal">{rows}</div>
</div>"""
    script = '<span class="nb-script" aria-hidden="true">%s</span>' % e(s["script"]) if s.get("script") else ""
    return f"""<section id="servizi" class="nb-services">
<header class="nb-wrap nb-services__intro nb-reveal">{script}{kicker(s.get('kicker'), ' nb-kicker--center')}<h2 class="nb-display">{rich(s['title'])}</h2><p>{e(s.get('text'))}</p></header>
{carousel}
{info}
</section>"""


def trail(c):
    t = c.get("trail")
    if not t:
        return ""
    route = ""
    if t.get("from") and t.get("to"):
        route = '<p class="nb-trail__route" aria-hidden="true"><span>%s</span><i></i><span>%s</span></p>' % (e(t["from"]), e(t["to"]))
    return f"""<section id="{e(t.get('id', 'numero'))}" class="nb-trail">
<div class="nb-wrap nb-trail__grid">
<figure class="nb-trail__main nb-reveal">{img(t['main'], t.get('main_alt'))}</figure>
<figure class="nb-trail__detail nb-reveal">{img(t['detail'], t.get('detail_alt'))}</figure>
<div class="nb-trail__copy nb-reveal"><p class="nb-trail__number">{e(t['number'])}<small>{e(t.get('unit'))}</small></p>{kicker(t.get('kicker'))}<h2 class="nb-title">{rich(t['title'])}</h2><p>{e(t.get('text'))}</p>{route}</div>
</div>
</section>"""


def around(c):
    a = c.get("around")
    if not a:
        return ""
    stops = a["stops"]
    n = len(stops)
    home = (c["contact"]["lat"], c["contact"]["lng"])
    buttons, arts = [], []
    for i, s in enumerate(stops):
        buttons.append('<li role="presentation"><button type="button" role="tab" data-go="%d" aria-selected="%s" tabindex="%d"><span>%02d</span>%s</button></li>' % (
            i, "true" if i == 0 else "false", 0 if i == 0 else -1, i + 1, e(s["name"])))
        arts.append('<article class="nb-around__stop" role="tabpanel" data-stop="%d"%s><p class="nb-around__count">%02d / %02d</p>'
                    '<h4 class="nb-around__name">%s</h4><p class="nb-around__meta"><b>%s</b> <span>%s</span></p><p>%s</p></article>' % (
                        i, " hidden" if i else "", i + 1, n, e(s["name"]), e(s.get("distance")), e(s.get("type")), e(s.get("text"))))
    svg = map_svg(home, stops, a.get("rings", [10, 25, 50]), c["brand"].get("short") or c["brand"]["name"])
    return f"""<section id="dintorni" class="nb-around" data-around>
<header class="nb-wrap nb-around__intro nb-reveal">{kicker(a.get('kicker'), ' nb-kicker--center')}<h2 class="nb-display">{rich(a['title'])}</h2><p>{e(a.get('text'))}</p></header>
<div class="nb-wrap">
<header class="nb-around__panel-head nb-reveal">{kicker(a.get('panel_kicker', 'A poca distanza'), ' nb-kicker--center')}<h3 class="nb-title">{e(a.get('panel_title', 'Da non perdere'))}</h3></header>
<div class="nb-around__panel nb-reveal">
<div class="nb-around__photos" aria-hidden="true"></div>
<div class="nb-around__map" role="img" aria-label="Mappa delle distanze da {e(c['brand']['name'])}">
{svg}
<p class="nb-around__note">Distanze stradali indicative</p></div>
<div class="nb-around__side"><ol class="nb-around__list" role="tablist" aria-orientation="vertical">{''.join(buttons)}</ol>
<div class="nb-around__stops">{''.join(arts)}</div></div>
</div>
</div>
</section>"""


def cards(c):
    s = c.get("cards")
    if not s:
        return ""
    items = []
    for it in s["items"]:
        attrs, dis = link_attrs(it.get("href"))
        items.append(
            '<li class="nb-card nb-reveal"><a class="nb-card__inner%s"%s><span class="nb-card__img">%s</span>'
            '<span class="nb-card__meta">%s</span><span class="nb-card__title">%s</span><span class="nb-card__text">%s</span>'
            '<span class="nb-link">Scopri %s</span></a></li>' % (
                dis, attrs, img(it["image"], it.get("alt")), e(it.get("meta")), e(it["title"]), e(it.get("text")), ICON["arrow"]))
    return f"""<section id="scopri" class="nb-cards nb-dark nb-cards--cols-{min(len(items), 4)}">
<div class="nb-wrap"><header class="nb-head nb-reveal">{kicker(s.get('kicker'))}<h2 class="nb-title">{rich(s['title'])}</h2></header>
<ul class="nb-cards__grid">{''.join(items)}</ul></div>
</section>"""


def reviews(c):
    s = c.get("reviews")
    if not s or not s.get("items"):
        return ""
    items = []
    for r in s["items"]:
        score = '<b>%s%s</b>' % (ICON["star"], e(r["score"])) if r.get("score") else ""
        title = '<p class="nb-review__title">%s</p>' % e(r["title"]) if r.get("title") else ""
        date = " <span>· %s</span>" % e(r["date"]) if r.get("date") else ""
        items.append('<li class="nb-review nb-reveal"><figure><p class="nb-review__source"><span>%s</span>%s</p>'
                     '<blockquote>%s<p>%s</p></blockquote><figcaption>%s%s</figcaption></figure></li>' % (
                         e(r.get("source")), score, title, e(r["text"]), e(r["author"]), date))
    return f"""<section id="recensioni" class="nb-reviews">
<div class="nb-wrap"><header class="nb-head nb-head--center nb-reveal">{kicker(s.get('kicker', 'Dicono di noi'), ' nb-kicker--center')}<h2 class="nb-display">{rich(s['title'])}</h2></header>
<ul class="nb-reviews__grid">{''.join(items)}</ul></div>
</section>"""


def wa_url(c):
    ct = c["contact"]
    if not ct.get("whatsapp"):
        return ""
    msg = ct.get("whatsapp_message", "Buongiorno, vorrei maggiori informazioni")
    from urllib.parse import quote
    return "https://wa.me/%s?text=%s" % ("".join(ch for ch in ct["whatsapp"] if ch.isdigit()), quote(msg))


def contact_buttons(c, cls):
    ct = c["contact"]
    out = []
    if wa_url(c):
        out.append('<a class="%s" href="%s" target="_blank" rel="noopener">%sWhatsApp</a>' % (cls, e(wa_url(c)), ICON["whatsapp"]))
    if ct.get("email"):
        out.append('<a class="%s" href="mailto:%s">%s%s</a>' % (cls, e(ct["email"]), ICON["mail"], e(ct["email"])))
    if ct.get("phone"):
        out.append('<a class="%s" href="tel:%s">%s%s</a>' % (cls, e(ct["phone"]), ICON["phone"], e(ct.get("phone_display") or ct["phone"])))
    return "".join(out)


def contact(c):
    s = c["contact_section"]
    book = ""
    if c.get("booking", {}).get("url"):
        book = '<div class="nb-contact__book nb-reveal"><a class="nb-btn nb-btn--ochre" href="%s" target="_blank" rel="noopener">%s%s</a></div>' % (
            e(c["booking"]["url"]), ICON["calendar"], e(c["booking"].get("cta", "Verifica disponibilità")))
    return f"""<section id="contatti" class="nb-contact nb-dark">
<div class="nb-contact__img">{img(s['image'], s.get('alt'))}</div>
<div class="nb-wrap nb-contact__inner">
<div class="nb-contact__box nb-reveal">{kicker(s.get('kicker', 'Il vostro soggiorno'))}<h2 class="nb-display">{rich(s['title'])}</h2><p>{e(s.get('text'))}</p>
<div class="nb-contact__actions">{contact_buttons(c, 'nb-btn nb-btn--ghost')}</div></div>
{book}
</div>
</section>"""


def footer(c):
    ct, b = c["contact"], c["brand"]
    addr = "<br>".join(e(x) for x in ct.get("address", []))
    maps = "https://www.google.com/maps/search/?api=1&query=%s%%2C%s" % (ct["lat"], ct["lng"])
    lst = []
    for p, d in ((ct.get("phone"), ct.get("phone_display")), (ct.get("phone2"), ct.get("phone2_display"))):
        if p:
            lst.append('<li><a href="tel:%s">%s</a></li>' % (e(p), e(d or p)))
    if ct.get("email"):
        lst.append('<li><a href="mailto:%s">%s</a></li>' % (e(ct["email"]), e(ct["email"])))
    for so in ct.get("social", []):
        lst.append('<li><a href="%s" target="_blank" rel="noopener">%s</a></li>' % (e(so["href"]), e(so["label"])))
    legal = "".join('<li><a class="is-disabled" aria-disabled="true" title="%s">%s</a></li>' % (DISABLED_TITLE, x) for x in ("Privacy Policy", "Cookie Policy"))
    ids = []
    if b.get("cin"):
        ids.append("CIN " + e(b["cin"]))
    if b.get("vat"):
        ids.append("P.IVA " + e(b["vat"]))
    cin = '<p class="nb-footer__cin">%s</p>' % " · ".join(ids) if ids else ""
    return f"""<footer class="nb-footer nb-dark">
<div class="nb-wrap nb-footer__grid">
<div class="nb-footer__brand{' nb-footer__brand--wordmark' if b.get('logo_mode') == 'wordmark' else ''}">{brand_html(b, 'nb-footer__brand')}</div>
<div><p class="nb-kicker nb-kicker--plain">Dove siamo</p><address>{addr}</address>
<a class="nb-link" href="{e(maps)}" target="_blank" rel="noopener">Indicazioni stradali {ICON['arrow']}</a></div>
<div><p class="nb-kicker nb-kicker--plain">Contatti</p><ul class="nb-footer__list">{''.join(lst)}</ul></div>
<div><p class="nb-kicker nb-kicker--plain">Informazioni</p><ul class="nb-footer__list">{legal}</ul>{cin}</div>
</div>
<div class="nb-wrap nb-footer__bottom"><p>© 2026 {e(b.get('legal_name') or (b.get('prefix', '') + ' ' + b['name']).strip())}</p></div>
</footer>"""


def dock_and_bar(c):
    ct = c["contact"]
    title = c["contact_section"].get("dock_title", "Vi rispondiamo di persona.")
    dock = f"""<aside class="nb-dock" data-dock aria-label="Contattaci">
<div class="nb-dock__panel" id="nb-dock-panel" hidden><p class="nb-dock__title">{e(title)}</p>{contact_buttons(c, '')}</div>
<button class="nb-dock__toggle" type="button" aria-expanded="false" aria-controls="nb-dock-panel" data-dock-toggle><span><small>Parla con noi</small>Contattaci</span><i>{ICON['plus']}</i></button>
</aside>"""
    bar = []
    if c.get("booking", {}).get("url"):
        bar.append('<a class="nb-mbar__book" href="%s" target="_blank" rel="noopener">%s%s</a>' % (e(c["booking"]["url"]), ICON["calendar"], e(c["booking"].get("label", "Prenota"))))
    else:
        first = wa_url(c) or ("mailto:" + ct["email"] if ct.get("email") else "")
        bar.append('<a class="nb-mbar__book" href="%s"%s>%sRichiedi disponibilità</a>' % (e(first), ' target="_blank" rel="noopener"' if first.startswith("http") else "", ICON["calendar"]))
    if wa_url(c):
        bar.append('<a class="nb-mbar__icon" href="%s" target="_blank" rel="noopener" aria-label="WhatsApp">%s</a>' % (e(wa_url(c)), ICON["whatsapp"]))
    if ct.get("phone"):
        bar.append('<a class="nb-mbar__icon" href="tel:%s" aria-label="Chiama">%s</a>' % (e(ct["phone"]), ICON["phone"]))
    if ct.get("email"):
        bar.append('<a class="nb-mbar__icon" href="mailto:%s" aria-label="Email">%s</a>' % (e(ct["email"]), ICON["mail"]))
    return dock + '\n<nav class="nb-mbar" data-mbar aria-label="Prenota o contattaci">' + "".join(bar) + "</nav>"


def page(c):
    sections = [hero(c), story(c), stays(c), features(c), services(c), trail(c), around(c), cards(c), reviews(c), contact(c)]
    body = "\n".join(s for s in sections if s)
    return f"""<!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>{e(c['seo_title'])}</title>
<meta name="description" content="{e(c.get('seo_description'))}">
<link rel="icon" href="{e(c['brand'].get('favicon') or c['brand'].get('logo', 'logo.svg'))}">
<link rel="stylesheet" href="../_assets/preview.css">
<link rel="stylesheet" href="theme.css">
</head>
<body class="home has-hero">
{header(c)}
<main id="contenuto" class="nb-main">
{body}
</main>
{footer(c)}
{dock_and_bar(c)}
<script src="../_assets/preview.js"></script>
</body>
</html>
"""


def build(slug):
    folder = ROOT / slug
    content = json.loads((folder / "content.json").read_text(encoding="utf-8"))
    (folder / "index.html").write_text(page(content), encoding="utf-8")
    missing = []
    text = (folder / "index.html").read_text(encoding="utf-8")
    import re
    for src in set(re.findall(r'src="([^"]+)"', text)):
        if not src.startswith(("http", "../_assets")) and not (folder / src).exists():
            missing.append(src)
    print("%-22s ok%s" % (slug, ("  MANCANO: " + ", ".join(sorted(missing))) if missing else ""))
    return not missing


if __name__ == "__main__":
    slugs = sys.argv[1:] or sorted(p.name for p in ROOT.iterdir() if p.is_dir() and not p.name.startswith("_") and (p / "content.json").exists())
    ok = all([build(s) for s in slugs])
    sys.exit(0 if ok else 1)
