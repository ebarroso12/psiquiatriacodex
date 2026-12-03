"""Insere o aprofundamento de cada aula antes dos pontos-chave. Reexecutável.

uso: python scripts/juntar-completas.py caminho/das/aulas pasta/das/completas

Recusa arquivos com tags ou atributos fora da lista, ou com tags sem fechamento.
"""
import re
import sys
from html.parser import HTMLParser
from pathlib import Path

AULAS, COMPLETAS = Path(sys.argv[1]), Path(sys.argv[2])
PERMITIDAS = set("h4 h5 p ul ol li b table thead tbody tr th td blockquote details summary br sub sup i".split())
ATRIBUTOS = {("li", "value"), ("td", "colspan"), ("th", "colspan"), ("td", "rowspan"), ("th", "rowspan")}
INICIO, FIM = "<!--completa:inicio-->", "<!--completa:fim-->"


class Conferir(HTMLParser):
    def __init__(self):
        super().__init__()
        self.pilha, self.erros = [], []

    def handle_starttag(self, tag, attrs):
        proibidos = [a for a, v in attrs if (tag, a) not in ATRIBUTOS or not (v or "").isdigit()]
        if tag not in PERMITIDAS or proibidos:
            self.erros.append(f"tag ou atributo não permitido: {tag} {attrs}")
        elif tag != "br":
            self.pilha.append(tag)

    def handle_endtag(self, tag):
        if tag == "br":
            return
        if not self.pilha or self.pilha.pop() != tag:
            self.erros.append(f"fechamento inesperado: {tag}")

    def handle_comment(self, texto):
        self.erros.append("comentário não permitido")


feitas, faltam, falhas, palavras = 0, [], [], 0
for arquivo in sorted(AULAS.glob("M*/aula-*.html")):
    extra = COMPLETAS / arquivo.name
    if not extra.exists():
        faltam.append(arquivo.stem[-3:])
        continue
    conteudo = extra.read_text(encoding="utf-8").strip()
    conferencia = Conferir()
    conferencia.feed(conteudo)
    conferencia.close()
    if conferencia.erros or conferencia.pilha:
        falhas.append((arquivo.stem, (conferencia.erros or [f"sem fechar: {conferencia.pilha}"])[:3]))
        continue
    bloco = (f"{INICIO}\n<h3>Aula completa: aprofundamento</h3>\n"
             "<p><small>Texto produzido com inteligência artificial a partir dos livros de referência e de "
             "conhecimento do modelo, sem revisão médica humana. Confira doses, critérios e normas na fonte."
             f"</small></p>\n{conteudo}\n{FIM}\n")
    texto = re.sub(re.escape(INICIO) + r".*?" + re.escape(FIM) + r"\n?", "",
                   arquivo.read_text(encoding="utf-8"), flags=re.S)
    ponto = texto.find("<h3>Pontos-chave")
    if ponto < 0:
        ponto = texto.find("<h3>Vídeos")
    if ponto < 0:
        falhas.append((arquivo.stem, ["sem local de inserção"]))
        continue
    arquivo.write_text(texto[:ponto] + bloco + texto[ponto:], encoding="utf-8", newline="")
    palavras += len(re.sub(r"<[^>]+>", " ", conteudo).split())
    feitas += 1
print(f"inseridas={feitas} palavras={palavras} faltam={faltam}")
for falha in falhas:
    print("FALHA", *falha)
sys.exit(1 if falhas else 0)
