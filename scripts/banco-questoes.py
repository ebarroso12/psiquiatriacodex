"""Valida o banco de questões, gera a versão às cegas e compara com as respostas do revisor.

uso:
  python scripts/banco-questoes.py validar PASTA_BANCO
  python scripts/banco-questoes.py cegar PASTA_BANCO M03 saida.txt
  python scripts/banco-questoes.py comparar PASTA_BANCO M03 respostas.txt

O arquivo de respostas tem uma linha por questão: CODIGO LETRA [observação].
"""
import collections
import random
import re
import sys
from pathlib import Path

BLOCO = re.compile(r"^::(\S+?)::\s*(.*?)(?<!\\)\{\n(.*?)^\}", re.M | re.S)


def ler(arquivo):
    texto = arquivo.read_text(encoding="utf-8")
    saida, erros = [], []
    for codigo, enunciado, corpo in BLOCO.findall(texto):
        corpo = corpo.partition("####")[0]
        opcoes = []
        for linha in corpo.strip().splitlines():
            linha = linha.strip()
            if not linha.startswith(("=", "~")):
                erros.append(f"{codigo}: linha inesperada")
                continue
            partes = re.split(r"(?<!\\)#", linha[1:], maxsplit=1)
            if re.search(r"(?<!\\)[~={}]", partes[0]):
                erros.append(f"{codigo}: caractere sem escape na alternativa")
            opcoes.append((linha[0] == "=", partes[0].strip()))
        if re.search(r"(?<!\\)[~=#}:]", enunciado):
            erros.append(f"{codigo}: caractere sem escape no enunciado")
        if len(opcoes) != 5 or sum(c for c, _ in opcoes) != 1:
            erros.append(f"{codigo}: precisa de 5 alternativas e 1 correta")
        saida.append((codigo, enunciado.strip(), opcoes))
    if len(saida) != len(re.findall(r"^::", texto, re.M)):
        erros.append(f"{arquivo.name}: há questões que não foram lidas")
    return saida, erros


def embaralhar(codigo, opcoes):
    ordem = list(opcoes)
    random.Random(codigo).shuffle(ordem)
    return ordem


def limpar(texto):
    return re.sub(r"\\([:=#~{}])", r"\1", texto)


acao, pasta = sys.argv[1], Path(sys.argv[2])
if acao == "validar":
    todas, falhas = [], []
    arquivos = sorted(arquivo for arquivo in pasta.glob("[MN]*.gift") if arquivo.is_file())
    if not arquivos:
        falhas.append("Nenhum arquivo M*.gift ou N*.gift no banco.")
    for arquivo in arquivos:
        questoes, erros = ler(arquivo)
        todas += questoes
        falhas += erros
        if not questoes:
            falhas.append(f"{arquivo.name}: nenhuma questão válida foi lida")
        for codigo, _, _ in questoes:
            if not re.fullmatch(r"B[0-9]{3}-[0-9]{2}", codigo):
                falhas.append(f"{arquivo.name}: código {codigo} incompatível com o importador (Bddd-dd)")
        certas = [next(o for c, o in q[2] if c) for q in questoes if any(c for c, _ in q[2])]
        maiores = sum(len(next((o for c, o in q[2] if c), "")) == max((len(o) for _, o in q[2]), default=0)
                      for q in questoes)
        print(f"{arquivo.stem}: {len(questoes)} questões, correta é a mais longa em "
              f"{100 * maiores // max(len(certas), 1)}%")
    repetidos = [c for c, n in collections.Counter(q[0] for q in todas).items() if n > 1]
    enunciados = [c for c, n in collections.Counter(q[1].lower() for q in todas).items() if n > 1]
    falhas += [f"código repetido: {c}" for c in repetidos] + [f"enunciado repetido: {e[:60]}" for e in enunciados]
    print(f"total={len(todas)} falhas={len(falhas)}")
    print("\n".join(falhas[:40]))
    sys.exit(1 if falhas else 0)

questoes, _ = ler(pasta / f"{sys.argv[3]}.gift")
if acao == "cegar":
    linhas = []
    for codigo, enunciado, opcoes in questoes:
        linhas.append(f"{codigo} {limpar(enunciado)}")
        linhas += [f"  {l}) {limpar(o)}" for l, (_, o) in zip("ABCDE", embaralhar(codigo, opcoes))]
    Path(sys.argv[4]).write_text("\n".join(linhas), encoding="utf-8")
    print(f"{len(questoes)} questões sem gabarito")
elif acao == "comparar":
    respostas = {}
    for linha in Path(sys.argv[4]).read_text(encoding="utf-8").splitlines():
        achado = re.fullmatch(r"\s*(B\d{3}-\d{2})\W+?([A-E?])(?:[\s:;,-]+(.*?))?\s*", linha)
        if achado:
            codigo, letra, nota = achado.groups()
            if codigo in respostas:
                sys.exit(f"Resposta duplicada: {codigo}")
            respostas[codigo] = (letra, nota or "")
    desconhecidas = respostas.keys() - {codigo for codigo, _, _ in questoes}
    if desconhecidas:
        sys.exit("IDs fora do módulo: " + ", ".join(sorted(desconhecidas)))
    iguais = 0
    for codigo, enunciado, opcoes in questoes:
        certa = next(l for l, (c, _) in zip("ABCDE", embaralhar(codigo, opcoes)) if c)
        dada, nota = respostas.get(codigo, ("-", "sem resposta"))
        if dada == certa and not nota.upper().startswith("DUVIDA"):
            iguais += 1
        else:
            print(f"{codigo} gabarito={certa} revisor={dada} {nota}")
    print(f"concordam {iguais} de {len(questoes)}")
    print(f"cobertura={len(respostas)}/{len(questoes)}")
