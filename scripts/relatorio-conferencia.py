"""Reúne, em um único HTML, o que foi corrigido com fonte e o que não pôde ser confirmado.

uso: python scripts/relatorio-conferencia.py pasta/das/correcoes saida.html
"""
import html
import json
import sys
from pathlib import Path

pasta, saida = Path(sys.argv[1]), Path(sys.argv[2])
modulos = sorted((json.loads(f.read_text(encoding="utf-8")) | {"modulo": f.stem} for f in pasta.glob("M*.json")),
                 key=lambda d: d["modulo"])
# A segunda rodada (R-MNN) soma correções e substitui a lista de pendências do módulo.
for d in modulos:
    extra = pasta / f"R-{d['modulo']}.json"
    if extra.is_file():
        r = json.loads(extra.read_text(encoding="utf-8"))
        d["correcoes"] = d.get("correcoes", []) + r.get("correcoes", [])
        d["nao_confirmado"] = r.get("nao_confirmado", [])
# A terceira rodada (arquivo único T-pendencias) soma correções e substitui todas as pendências.
terceira = pasta / "T-pendencias.json"
if terceira.is_file():
    t = json.loads(terceira.read_text(encoding="utf-8"))
    for d in modulos:
        do_modulo = lambda lista: [x for x in lista if x.get("arquivo", "").split("/")[0].replace("banco", "") == d["modulo"]
                                   or x.get("arquivo", "") == f"banco/{d['modulo']}.gift"]
        d["correcoes"] = d.get("correcoes", []) + do_modulo(t.get("correcoes", []))
        d["nao_confirmado"] = do_modulo(t.get("nao_confirmado", []))
    soltos = [x for x in t.get("nao_confirmado", []) if x.get("arquivo", "").startswith("M14/")]
    if soltos:
        modulos.append({"modulo": "M14", "correcoes": [], "nao_confirmado": soltos})
# Ajustes finais (U-*.json), feitos ao decidir as questões sinalizadas.
for extra in sorted(pasta.glob("U-*.json")):
    for c in json.loads(extra.read_text(encoding="utf-8")).get("correcoes", []):
        sigla = c.get("arquivo", "").split("/")[0]
        alvo = next((d for d in modulos if d["modulo"] == sigla), None)
        if alvo:
            alvo.setdefault("correcoes", []).append(c)
# A rodada final (U-F) traz a lista vigente do que continua em aberto.
final = pasta / "U-F.json"
if final.is_file():
    abertos = json.loads(final.read_text(encoding="utf-8")).get("nao_confirmado", [])
    for d in modulos:
        d["nao_confirmado"] = [x for x in abertos if x.get("arquivo", "").split("/")[0] == d["modulo"]]
    sem_modulo = {x.get("arquivo", "").split("/")[0] for x in abertos} - {d["modulo"] for d in modulos}
    for sigla in sorted(sem_modulo):
        modulos.append({"modulo": sigla, "correcoes": [],
                        "nao_confirmado": [x for x in abertos if x.get("arquivo", "").split("/")[0] == sigla]})
ordem = {"alta": 0, "media": 1, "baixa": 2}
total = sum(len(d.get("correcoes", [])) for d in modulos)
altas = sum(c.get("gravidade") == "alta" for d in modulos for c in d.get("correcoes", []))
pendentes = sum(len(d.get("nao_confirmado", [])) for d in modulos)

partes = [f"<p>{total} correções com fonte, {altas} de gravidade alta, {pendentes} itens sem confirmação, "
          f"em {len(modulos)} arquivos de conferência. Feita com inteligência artificial, sem revisão médica "
          "ou jurídica humana.</p>", "<h2>1. O que ainda precisa ser confirmado</h2>"]
for d in modulos:
    itens = "".join(f"<tr><td>{html.escape(n.get('arquivo', ''))}</td><td>{html.escape(n.get('trecho', ''))}</td>"
                    f"<td>{html.escape(n.get('porque', ''))}</td></tr>" for n in d.get("nao_confirmado", []))
    if itens:
        partes.append(f"<h3>{d['modulo']}</h3><table><tr><th>Arquivo</th><th>Trecho</th><th>Motivo</th></tr>{itens}</table>")
partes.append("<h2>2. Correções aplicadas</h2>")
for d in modulos:
    linhas = "".join(
        f"<tr><td>{html.escape(c.get('gravidade', ''))}</td><td>{html.escape(c.get('arquivo', ''))}</td>"
        f"<td>{html.escape(c.get('motivo', ''))}</td><td>{html.escape(c.get('fonte', ''))}</td></tr>"
        for c in sorted(d.get("correcoes", []), key=lambda c: ordem.get(c.get("gravidade"), 3)))
    partes.append(f"<h3>{d['modulo']}</h3><p>{html.escape(str(d.get('conferido', '')))}</p>"
                  f"<table><tr><th>Grau</th><th>Arquivo</th><th>Motivo</th><th>Fonte</th></tr>{linhas}</table>")

estilo = ("body{font:10pt/1.45 'Segoe UI',Arial,sans-serif;color:#17212b;margin:0}h1,h2,h3{color:#123f5e}"
          "table{width:100%;border-collapse:collapse;font-size:8.5pt;table-layout:fixed;margin:2mm 0 5mm}"
          "td,th{border:1px solid #b6c6d2;padding:1.2mm;vertical-align:top;overflow-wrap:anywhere}"
          "th{background:#e7f0f5}tr{break-inside:avoid}")
saida.write_text(f"<!doctype html><html lang='pt-BR'><head><meta charset='utf-8'><title>Conferência nas fontes"
                 f"</title><style>{estilo}</style></head><body><h1>Conferência das aulas nas fontes</h1>"
                 f"{''.join(partes)}</body></html>", encoding="utf-8")
try:
    from playwright.sync_api import sync_playwright
    with sync_playwright() as p:
        navegador = p.chromium.launch()
        pagina = navegador.new_page()
        pagina.goto(saida.resolve().as_uri())
        pagina.pdf(path=str(saida.with_suffix(".pdf")), format="A4", landscape=True, print_background=True,
                   margin={"top": "12mm", "bottom": "12mm", "left": "10mm", "right": "10mm"})
        navegador.close()
    saida.unlink()
    saida = saida.with_suffix(".pdf")
except ImportError:
    pass
print(f"{saida.name} correcoes={total} altas={altas} pendentes={pendentes}")
