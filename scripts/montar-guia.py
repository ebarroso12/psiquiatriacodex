"""Transforma o fragmento HTML de um guia em página completa e em PDF.

uso: python scripts/montar-guia.py fragmento.html "Título" pasta_da_pagina arquivo.pdf
"""
import html
import sys
from pathlib import Path

fragmento, titulo, pasta, pdf = sys.argv[1], sys.argv[2], Path(sys.argv[3]), Path(sys.argv[4])
ESTILO = """
body{font:16px/1.55 system-ui,"Segoe UI",sans-serif;color:#17212b;margin:0 auto;padding:1rem;max-width:68rem;
overflow-wrap:break-word}
h1{font-size:2.1rem;line-height:1.2;color:#0c3d4f}h2{font-size:1.5rem;color:#0c3d4f;margin-top:2.2rem;
border-top:2px solid #cfdde1;padding-top:.8rem}h3{font-size:1.15rem;color:#123f5e;margin-top:1.5rem}
a{color:#0b5e78}.tbl{overflow-x:auto;margin:.6rem 0 1.2rem}table{border-collapse:collapse;width:100%;font-size:.9rem}
td,th{border:1px solid #cfdde1;padding:.4rem .5rem;text-align:left;vertical-align:top}th{background:#eef4f5}
details{border:1px solid #cfdde1;border-radius:.5rem;padding:.5rem .8rem;margin:.5rem 0}summary{cursor:pointer;font-weight:600}
@media print{body{font-size:10pt;padding:0;max-width:none}table{font-size:8pt;table-layout:auto}.tbl{overflow:visible}
tr{break-inside:avoid}h2,h3{break-after:avoid}a{text-decoration:none}}
"""
corpo = Path(fragmento).read_text(encoding="utf-8")
topo = "" if "<h1" in corpo else f"<h1>{html.escape(titulo)}</h1>"
pagina = (f"<!doctype html>\n<html lang=\"pt-BR\"><head><meta charset=\"utf-8\">"
          f"<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\"><title>{html.escape(titulo)}</title>"
          f"<style>{ESTILO}</style></head><body>{topo}\n{corpo}\n</body></html>\n")
pasta.mkdir(parents=True, exist_ok=True)
(pasta / "index.html").write_text(pagina, encoding="utf-8", newline="\n")

from playwright.sync_api import sync_playwright

with sync_playwright() as p:
    navegador = p.chromium.launch()
    folha = navegador.new_page()
    folha.goto((pasta / "index.html").resolve().as_uri())
    folha.eval_on_selector_all("details", "es => es.forEach(e => e.open = true)")
    folha.pdf(path=str(pdf), format="A4", landscape=True, print_background=True,
              margin={"top": "12mm", "bottom": "12mm", "left": "10mm", "right": "10mm"},
              display_header_footer=True, header_template="<span></span>",
              footer_template="<div style='font-size:8px;width:100%;text-align:center'>"
                              "<span class='pageNumber'></span> / <span class='totalPages'></span></div>")
    folha.set_viewport_size({"width": 360, "height": 800})
    sobra = folha.evaluate("document.documentElement.scrollWidth - innerWidth")
    quebradas = folha.eval_on_selector_all(
        "a[href^='#']", "es => es.map(e => e.getAttribute('href').slice(1)).filter(i => i && !document.getElementById(i))")
    navegador.close()
print(f"pagina_ok pdf={pdf.stat().st_size} rolagem_360={sobra}px ancoras_quebradas={len(quebradas)}")
