"""Gera apostilas em PDF, caderno de questões, revisão rápida, guia de estudo e flashcards.

uso: python scripts/gerar-material.py caminho/das/aulas pasta/de/saida [pasta/do/banco]

As aulas ficam fora do repositório público. Requer o pacote playwright com o Chromium instalado.
"""
import csv
import html
import re
import sys
from pathlib import Path

from playwright.sync_api import sync_playwright

REPO = Path(__file__).resolve().parent.parent
AULAS = Path(sys.argv[1]).resolve()
SAIDA = Path(sys.argv[2]).resolve()
SAIDA.mkdir(parents=True, exist_ok=True)

AVISO = ("Material de estudo pessoal, produzido e revisado com inteligência artificial, sem revisão "
         "médica humana. Confira doses, critérios e normas na fonte antes de aplicar em pacientes. "
         "Não é material oficial da ABP.")

CSS = """
@page { size: A4; margin: 18mm 16mm 18mm 16mm; }
* { box-sizing: border-box; }
body { font: 10.5pt/1.5 'Segoe UI', Arial, sans-serif; color: #17212b; margin: 0; }
h1, h2, h3, h4 { color: #123f5e; line-height: 1.25; break-after: avoid; }
h1 { font-size: 24pt; margin: 0 0 6mm; }
h2 { font-size: 15pt; border-bottom: 2px solid #1f6f8b; padding-bottom: 2mm; margin: 0 0 4mm; }
h3 { font-size: 12pt; margin: 5mm 0 2mm; }
h4 { font-size: 11pt; margin: 4mm 0 1.5mm; }
p, li { orphans: 3; widows: 3; }
ul, ol { padding-left: 6mm; margin: 2mm 0; }
table { width: 100%; border-collapse: collapse; font-size: 9pt; margin: 3mm 0; }
th, td { border: 1px solid #b6c6d2; padding: 1.5mm 2mm; text-align: left; vertical-align: top; }
th { background: #e7f0f5; }
tr { break-inside: avoid; }
blockquote { margin: 3mm 0; padding: 2mm 4mm; background: #f3f7f9; border-radius: 2mm; }
a { color: #1d5f82; text-decoration: none; }
small { color: #52616d; }
.capa { height: 240mm; display: flex; flex-direction: column; justify-content: center; break-after: page; }
.capa p { font-size: 12pt; max-width: 140mm; }
.aviso { font-size: 9.5pt !important; background: #fff6e0; padding: 3mm 4mm; border-radius: 2mm; }
.aula { break-before: page; }
.indice { break-after: page; }
.livro { font-size: 9.5pt; background: #eaf4ee; padding: 2mm 4mm; border-radius: 2mm; }
.q { break-inside: avoid; margin-bottom: 4mm; }
.q ol { margin: 1mm 0 0; }
.gab { font-size: 9.5pt; margin-bottom: 2.5mm; break-inside: avoid; }
"""


def ler_csv(arquivo):
    with open(arquivo, encoding="utf-8-sig", newline="") as f:
        primeira = f.readline()
        f.seek(0)
        return list(csv.DictReader(f, delimiter=";" if ";" in primeira else ","))


def limpar(texto):
    return re.sub(r"\\([:=#~{}])", r"\1", texto).strip()


def questoes(arquivo):
    saida = []
    blocos = re.findall(r"^::(\S+?)::\s*(.*?)(?<!\\)\{\n(.*?)^\}", arquivo.read_text(encoding="utf-8"),
                        re.M | re.S)
    for ordem, (codigo, enunciado, corpo) in enumerate(blocos, 1):
        corpo, _, geral = corpo.partition("####")
        opcoes = []
        for linha in corpo.strip().splitlines():
            linha = linha.strip()
            partes = re.split(r"(?<!\\)#", linha[1:], maxsplit=1)
            opcoes.append((linha[0] == "=", limpar(partes[0]), limpar(partes[1]) if len(partes) > 1 else ""))
        if sum(o[0] for o in opcoes) != 1:
            raise SystemExit(f"Gabarito inválido em {codigo}")
        # Rotação fixa para a resposta certa mudar de posição entre as questões.
        giro = (ordem * 3 + sum(map(ord, codigo))) % len(opcoes)
        opcoes = opcoes[giro:] + opcoes[:giro]
        saida.append({"codigo": codigo, "enunciado": re.sub(r"^\d+\.\s*", "", limpar(enunciado)),
                      "opcoes": opcoes, "geral": limpar(geral)})
    return saida


def html_questao(q):
    itens = "".join(f"<li>{html.escape(o[1])}</li>" for o in q["opcoes"])
    return (f"<div class='q'><p><b>{q['codigo']}</b> {html.escape(q['enunciado'])}</p>"
            f"<ol type='A'>{itens}</ol></div>")


def html_gabarito(q):
    letra, certa = next((l, o) for l, o in zip("ABCDE", q["opcoes"]) if o[0])
    comentario = " ".join(filter(None, [certa[2], q["geral"] if q["geral"] != certa[2] else ""]))
    return (f"<div class='gab'><b>{q['codigo']} · {letra}</b> ({html.escape(certa[1])}). "
            f"{html.escape(comentario)}</div>")


def faixa(texto):
    inicio, _, fim = texto.partition("-")
    return range(int(inicio), int(fim or inicio) + 1)


capitulos = {l["capitulo"]: l["titulo"] for l in ler_csv(REPO / "conteudo" / "capitulos-tratado.csv")}
leitura = {n: l["capitulos"].split(",") for l in ler_csv(REPO / "conteudo" / "leitura-tratado.csv")
           for n in faixa(l["aulas"])}

aulas = []
for linha in ler_csv(AULAS / "indice.csv"):
    numero, modulo = int(linha["aula"]), int(linha["modulo"])
    base = AULAS / f"M{modulo:02d}" / f"aula-{numero:03d}"
    corpo = base.with_suffix(".html").read_text(encoding="utf-8")
    gift = base.with_suffix(".gift")
    aulas.append({"n": numero, "m": modulo, "modulo": linha["nome_modulo"], "titulo": linha["titulo"],
                  "html": corpo.replace("<details>", "<details open>"),
                  "q": questoes(gift) if gift.exists() else []})
if len(aulas) != 120:
    raise SystemExit(f"Esperadas 120 aulas, encontradas {len(aulas)}")


def onde_estudar(n):
    if n not in leitura:
        return ""
    itens = "; ".join(f"cap. {c}, {capitulos[c]}" for c in leitura[n])
    return f"<p class='livro'><b>Para aprofundar no Tratado de Psiquiatria da ABP (2022):</b> {html.escape(itens)}.</p>"


def documento(titulo, subtitulo, corpo):
    return (f"<!doctype html><html lang='pt-BR'><head><meta charset='utf-8'><title>{html.escape(titulo)}</title>"
            f"<style>{CSS}</style></head><body><div class='capa'><h1>{html.escape(titulo)}</h1>"
            f"<p>{html.escape(subtitulo)}</p><p class='aviso'>{AVISO}</p></div>{corpo}</body></html>")


def apostila(lista):
    indice = "".join(f"<li><a href='#a{a['n']}'>Aula {a['n']}. {html.escape(a['titulo'])}</a></li>" for a in lista)
    partes = [f"<div class='indice'><h2>Aulas</h2><ul>{indice}</ul></div>"]
    for a in lista:
        perguntas = "".join(map(html_questao, a["q"]))
        partes.append(f"<section class='aula' id='a{a['n']}'><h2>Aula {a['n']}. {html.escape(a['titulo'])}</h2>"
                      f"{onde_estudar(a['n'])}{a['html']}"
                      + (f"<h3>Questões da aula</h3>{perguntas}" if perguntas else "") + "</section>")
    gabarito = "".join(html_gabarito(q) for a in lista for q in a["q"])
    partes.append(f"<section class='aula'><h2>Gabarito comentado</h2>{gabarito}</section>")
    return "".join(partes)


documentos = []
modulos = sorted({a["m"] for a in aulas})
for m in modulos:
    lista = [a for a in aulas if a["m"] == m]
    documentos.append((f"Apostila-M{m:02d}", f"Módulo {m:02d}: {lista[0]['modulo']}",
                       f"Aulas {lista[0]['n']} a {lista[-1]['n']}, com questões e gabarito comentado.",
                       apostila(lista)))
documentos.append(("Apostila-completa", "Apostila completa de Psiquiatria",
                   "As 120 aulas em um só arquivo, para busca e leitura contínua.", apostila(aulas)))

ineditas = [(f"Questões inéditas, lote {f.stem[-2:]}", questoes(f))
            for f in sorted((REPO / "conteudo" / "tep").glob("lote-*.gift"))]
BANCO = Path(sys.argv[3]) if len(sys.argv) > 3 else None
novas = [(f"Banco TEP, módulo {f.stem[1:]}" + (", 2º lote" if f.stem[0] == "N" else ""), questoes(f))
         for f in sorted(BANCO.glob("[MN]*.gift"), key=lambda f: (f.stem[1:], f.stem[0]))] if BANCO else []
grupos = [(f"Módulo {m:02d}: {next(a['modulo'] for a in aulas if a['m'] == m)}",
           [q for a in aulas if a["m"] == m for q in a["q"]]) for m in modulos] + ineditas + novas
total = sum(len(q) for _, q in grupos)
corpo = "".join(f"<section class='aula'><h2>{html.escape(t)}</h2>{''.join(map(html_questao, q))}</section>"
                for t, q in grupos if q)
documentos.append(("Caderno-de-questoes", "Caderno de questões",
                   f"{total} questões para resolver sem consulta. O gabarito está em arquivo separado.", corpo))
corpo = "".join(f"<section class='aula'><h2>{html.escape(t)}</h2>{''.join(map(html_gabarito, q))}</section>"
                for t, q in grupos if q)
documentos.append(("Gabarito-comentado", "Gabarito comentado", f"Respostas das {total} questões do caderno.", corpo))

corpo, atual = [], None
for a in aulas:
    achado = re.search(r"<h3>Pontos-chave[^<]*</h3>\s*(<ul>.*?</ul>)", a["html"], re.S)
    if not achado:
        continue
    if a["m"] != atual:
        atual = a["m"]
        corpo.append(f"<h2>Módulo {atual:02d}: {html.escape(a['modulo'])}</h2>")
    corpo.append(f"<h4>Aula {a['n']}. {html.escape(a['titulo'])}</h4>{achado.group(1)}")
pontos = sum(1 for t in corpo if t.startswith("<h4>"))
documentos.append(("Revisao-rapida", "Revisão rápida",
                   f"Pontos-chave de {pontos} aulas, para as últimas semanas antes da prova.", "".join(corpo)))

linhas = "".join(
    f"<tr><td>{a['n']}</td><td>{a['m']:02d}</td><td>{html.escape(a['titulo'])}</td>"
    f"<td>{', '.join(leitura.get(a['n'], [])) or 'revisão'}</td><td></td></tr>" for a in aulas)
lista_cap = "".join(f"<li value='{c}'>{html.escape(t)}</li>" for c, t in capitulos.items())
guia = f"""<h2>Como estudar</h2>
<ol><li>Leia a aula e o capítulo indicado do Tratado.</li>
<li>Responda as questões sem consulta e só depois leia o gabarito.</li>
<li>Ao terminar o módulo, faça o simulado do módulo na plataforma.</li>
<li>Reveja em 7 e em 30 dias o que errou, com os flashcards.</li>
<li>Meta orientadora: 70% ou mais em cada módulo.</li></ol>
<h3>Ritmo sugerido de 20 semanas, cerca de 6 aulas por semana</h3>
<ul><li>Semanas 1 a 17: aulas 1 a 105, na ordem.</li><li>Semana 18: aulas 106 a 117.</li>
<li>Semanas 19 e 20: aulas 118 a 120, revisão rápida e simulados no formato da prova.</li></ul>
<p class='aviso'>A correspondência entre aulas e capítulos foi feita por tema, a partir do sumário do livro.</p>
<h2>Aulas e capítulos</h2><table><thead><tr><th>Aula</th><th>Módulo</th><th>Tema</th><th>Capítulos</th>
<th>Feito</th></tr></thead><tbody>{linhas}</tbody></table>
<h2>Capítulos do Tratado de Psiquiatria da ABP (2022)</h2><ol>{lista_cap}</ol>
<h3>Outros livros do seu acervo, por área</h3>
<ul><li>Psicopatologia (módulo 01): Dalgalarrondo, Psicopatologia e semiologia dos transtornos mentais.</li>
<li>Psicofarmacologia (módulo 03): Stahl, Psicofarmacologia e Guia de prescrição.</li>
<li>Suicídio (módulo 06): Crise suicida (Artmed, 2015).</li>
<li>Forense (módulo 13): Taborda e colaboradores, Psiquiatria forense.</li>
<li>Critérios diagnósticos: DSM-5-TR e CID-11.</li></ul>"""
documentos.append(("Guia-de-estudo", "Guia de estudo", "Ordem de estudo e leitura correspondente.", guia))

with sync_playwright() as p:
    navegador = p.chromium.launch()
    pagina = navegador.new_page()
    for nome, titulo, subtitulo, corpo in documentos:
        temporario = SAIDA / f"{nome}.html"
        temporario.write_text(documento(titulo, subtitulo, corpo), encoding="utf-8")
        pagina.goto(temporario.as_uri(), wait_until="load")
        pagina.pdf(path=str(SAIDA / f"{nome}.pdf"), format="A4", print_background=True,
                   prefer_css_page_size=True, display_header_footer=True, header_template="<span></span>",
                   footer_template=("<div style='width:100%;font-size:8px;color:#667;text-align:center'>"
                                    "<span class='pageNumber'></span> / <span class='totalPages'></span></div>"))
        temporario.unlink()
        print(f"{nome}.pdf {(SAIDA / f'{nome}.pdf').stat().st_size // 1024} KB")
    navegador.close()

with open(SAIDA / "flashcards-anki.csv", "w", encoding="utf-8-sig", newline="") as f:
    escritor = csv.writer(f, delimiter=";")
    for titulo, lista in grupos:
        for q in lista:
            certa = next(o for o in q["opcoes"] if o[0])
            verso = certa[1] + ". " + (q["geral"] or certa[2])
            escritor.writerow([html.escape(q["enunciado"]), html.escape(verso), q["codigo"]])
print(f"documentos={len(documentos)} questoes={total} flashcards={total}")
