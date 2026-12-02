"""Podcast fiel de uma aula, gerado no próprio computador (Kokoro, vozes em português).

A especialista lê o texto da aula sem reescrever; o apresentador abre cada parte, faz perguntas do banco
de questões, dá uma pausa e a especialista lê a resposta comentada. Só abreviaturas e símbolos são
expandidos para a leitura em voz alta; os números não mudam.

uso: gerar-podcast.py RAIZ_DO_PROJETO NUMERO [--roteiro] [--neural]   (--roteiro não gera o áudio;
--neural usa vozes neurais online do edge-tts: Antonio, e Francisca e Thalita alternando)
Requer: kokoro-onnx, soundfile, numpy; modelos em RAIZ/vozes/modelos; ffmpeg.
"""
import csv
import glob
import html
import json
import os
import random
import re
import subprocess
import sys
import unicodedata

APRESENTADOR, ESPECIALISTA = 'pm_alex', 'pf_dora'
# Vozes neurais (--neural): apresentador fixo; a especialista alterna entre duas vozes a cada parte da aula.
NEURAL_APRESENTADOR = 'pt-BR-AntonioNeural'
NEURAL_ESPECIALISTA = ['pt-BR-FranciscaNeural', 'pt-BR-ThalitaMultilingualNeural']
LIGACOES = ['Certo.', 'Vamos em frente.', 'Muito bem.', 'Seguimos.', 'Ok.', 'Agora vamos para a próxima parte.']
FECHOS = ['Entendi.', 'Certo, anotado.', 'Muito bem.']
PERGUNTAS_MAX = 8

TROCAS = [
    (r'\bmg/kg\b', 'miligramas por quilo'), (r'\bmg/dia\b', 'miligramas por dia'),
    (r'\bmg/mL\b', 'miligramas por mililitro'), (r'\bmg/semana\b', 'miligramas por semana'),
    (r'(?<=\d)\s*mg\b', ' miligramas'), (r'(?<=\d)\s*mcg\b', ' microgramas'), (r'(?<=\d)\s*g\b', ' gramas'),
    (r'(?<=\d)\s*mL\b', ' mililitros'), (r'(?<=\d)\s*kg\b', ' quilos'), (r'(?<=\d)\s*h\b', ' horas'),
    (r'\bIM\b', 'intramuscular'), (r'\bIV\b', 'intravenoso'), (r'\bVO\b', 'via oral'),
    (r'\bECG\b', 'eletrocardiograma'), (r'\bQTc\b', 'Q T C'), (r'\bQT\b', 'Q T'),
    (r'\bAPSG\b', 'A P S G'), (r'\bAPG\b', 'A P G'), (r'\bSNC\b', 'sistema nervoso central'),
    (r'\bvs\.?\b', 'versus'), (r'\bex\.:?', 'por exemplo,'),
    (r'5-HT(\d)([A-C])?', r'5 H T \1 \2'), (r'\b([DHM])(\d)\b', r'\1 \2'),
    (r'α\s*(\d)', r'alfa \1'), (r'β', 'beta '), (r'α', 'alfa '),
    (r'≥', ' maior ou igual a '), (r'≤', ' menor ou igual a '), (r'>', ' maior que '), (r'<', ' menor que '),
    (r'→', ' leva a '), (r'↑', ' aumento de '), (r'↓', ' redução de '), (r'~', ' cerca de '),
    (r'\s\+\s', ' mais '), (r'\s=\s', ' igual a '), (r'(?<=\d)\s*%', ' por cento'),
    (r'(?<=\d)\s*[–—-]\s*(?=\d)', ' a '),
]


def falar(texto):
    t = html.unescape(texto).replace('\\:', ':').replace('**', '')
    for padrao, novo in TROCAS:
        t = re.sub(padrao, novo, t)
    return re.sub(r'\s+', ' ', t).strip()


def simples(t):
    return unicodedata.normalize('NFD', t).encode('ascii', 'ignore').decode().lower()


def ler_aula(caminho):
    """Divide o texto em partes: (título, nível, [parágrafos])."""
    partes, titulo, nivel, paragrafos, cabecalho = [], None, 2, [], None
    for linha in open(caminho, encoding='utf-8').read().split('\n')[1:]:
        linha = linha.strip()
        if not linha:
            continue
        m = re.match(r'^(#{2,4})\s+(.*)', linha)
        if m:
            if titulo:
                partes.append((titulo, nivel, paragrafos))
            titulo, nivel, paragrafos, cabecalho = m.group(2), len(m.group(1)), [], None
        elif linha.startswith('|'):
            celulas = [c.strip() for c in linha.strip('|').split('|')]
            if cabecalho is None:
                cabecalho = celulas
            else:
                paragrafos.append(' '.join('%s: %s.' % (h, c.rstrip('.')) if h else c + '.'
                                           for h, c in zip(cabecalho, celulas) if c))
        else:
            cabecalho = None
            paragrafos.append(re.sub(r'^[-•]\s*', '', linha))
    if titulo:
        partes.append((titulo, nivel, paragrafos))
    return partes


def ler_questoes(raiz, n):
    arquivos = glob.glob(f'{raiz}/repo/conteudo/importado-120-aulas/M*/aula-{n}.gift') + \
        sorted(glob.glob(f'{raiz}/conteudo-privado/banco/[MN]*.gift'))
    questoes = []
    limpa = lambda s: re.sub(r'\\([:=~#{}])', r'\1', s).strip()
    for arquivo in arquivos:
        texto = open(arquivo, encoding='utf-8-sig').read()
        for m in re.finditer(rf'(?ms)^::((?:A|B){n}-[^:]+)::\s*(.*?)(?<!\\)\{{(.*?)\n\}}', texto):
            alternativas, geral = [], ''
            for linha in m.group(3).strip().split('\n'):
                linha = linha.strip()
                if linha.startswith('####'):
                    geral = limpa(linha[4:])
                elif linha[:1] in ('=', '~'):
                    partes = re.split(r'(?<!\\)#', linha[1:], maxsplit=1)
                    alternativas.append((limpa(partes[0]), linha[0] == '=', limpa(partes[1]) if len(partes) > 1 else ''))
            if sum(c for _, c, _ in alternativas) == 1:
                questoes.append({'id': m.group(1), 't': limpa(m.group(2)), 'a': alternativas, 'g': geral})
    return questoes


def distribuir(partes, questoes):
    """Uma pergunta ao fim das partes com mais palavras em comum com ela."""
    palavras = lambda t: set(re.findall(r'[a-z0-9]{4,}', simples(t)))
    candidatas = [i for i, (t, _, ps) in enumerate(partes)
                  if ps and not re.match(r'(objetivos|pontos-chave|caso clinico|segundo caso)', simples(t))]
    conjuntos = {i: palavras(partes[i][0] + ' ' + ' '.join(partes[i][2])) for i in candidatas}
    freq = {}
    for s in conjuntos.values():
        for p in s:
            freq[p] = freq.get(p, 0) + 1
    pares = []
    for q in questoes:
        alvo = palavras(q['t'] + ' ' + next(a for a, c, _ in q['a'] if c) + ' ' + q['g'])
        for i, s in conjuntos.items():
            comuns = alvo & s
            if len(comuns) >= 3:
                pares.append((sum(1 / freq[p] ** 2 for p in comuns) / len(s) ** .5, q['id'], i, q))
    escolhidas, usadas = {}, set()
    for _, ident, i, q in sorted(pares, key=lambda x: -x[0]):
        if len(escolhidas) >= PERGUNTAS_MAX:
            break
        if ident not in usadas and i not in escolhidas:
            escolhidas[i] = q
            usadas.add(ident)
    return escolhidas


def roteiro(raiz, n):
    partes = ler_aula(f'{raiz}/material/notebooklm/aula-{n}.txt')
    with open(f'{raiz}/repo/conteudo/importado-120-aulas/indice.csv', encoding='utf-8-sig') as f:
        linhas = list(csv.reader(f, delimiter=';' if ';' in open(f.name, encoding='utf-8-sig').readline() else ','))
    titulo = next((max(l, key=len) for l in linhas[1:] if str(int(n)) in [c.strip().lstrip('0') for c in l]), '')
    titulo = re.sub(r'\S+\.(html|gift)', '', titulo).strip()
    perguntas = distribuir(partes, ler_questoes(raiz, n))
    sorteio = random.Random(int(n))
    falas, capitulos, parte = [], [], [0]

    def diz(voz, texto, pausa=0.5):
        falas.append((voz, falar(texto), pausa, parte[0]))

    diz(APRESENTADOR, f'Aula {int(n)}. {titulo}. Eu abro cada parte e faço perguntas; o texto da aula é lido '
                      'sem reescrever. Material de estudo feito com inteligência artificial, sem revisão médica humana.', 1)
    for i, (nome, nivel, paragrafos) in enumerate(partes):
        parte[0] = i
        chave = simples(nome)
        capitulos.append((len(falas), nome))
        limpo = re.sub(r'^\d+\.\s*', '', nome)
        if re.match(r'(caso clinico|segundo caso)', chave):
            corte = next((k for k, p in enumerate(paragrafos) if re.match(r'(discussao|resposta comentada)', simples(p))),
                         None)
            diz(APRESENTADOR, f'{limpo}. Ouça e responda antes da discussão.', .6)
            for p in paragrafos[:corte]:
                diz(APRESENTADOR, p)
            if corte is not None:
                diz(APRESENTADOR, 'Pause se precisar. Pense na sua resposta.', 10)
                for p in paragrafos[corte:]:
                    diz(ESPECIALISTA, p)
        else:
            diz(APRESENTADOR, (sorteio.choice(LIGACOES) + ' ' if i % 3 == 1 else '') + limpo + '.', .7)
            for p in paragrafos:
                diz(ESPECIALISTA, p)
        if i in perguntas:
            q = perguntas[i]
            alternativas = q['a'][:]
            sorteio.shuffle(alternativas)
            diz(APRESENTADOR, 'Uma pergunta sobre o tema. ' + q['t'], .8)
            for letra, (a, _, _) in zip('ABCDE', alternativas):
                diz(APRESENTADOR, f'Alternativa {letra}: {a}', .35)
            diz(APRESENTADOR, 'Qual você marca? Pense.', 8)
            for letra, (a, certa, porque) in zip('ABCDE', alternativas):
                if certa:
                    diz(ESPECIALISTA, f'Resposta: alternativa {letra}. {a} {porque} {q["g"]}', 1)
            diz(APRESENTADOR, sorteio.choice(FECHOS), .5)
    parte[0] = len(partes)
    diz(APRESENTADOR, 'Fim da aula. Bom estudo.', .5)
    return falas, capitulos


def frases(texto, limite=240):
    blocos = ['']
    for parte in re.findall(r'[^.;!?:]+[.;!?:]*\s*', texto) or [texto]:
        while len(parte) > limite:
            corte = parte.rfind(' ', 0, limite)
            blocos.append(parte[:corte])
            parte = parte[corte + 1:]
        if len(blocos[-1]) + len(parte) > limite:
            blocos.append('')
        blocos[-1] += parte
    return [b.strip() for b in blocos if b.strip()]


def neural(texto, voz):
    """Fala com voz neural (serviço online gratuito; o texto da aula sai do computador). Devolve PCM float32 24 kHz."""
    import asyncio
    import edge_tts
    import numpy as np

    async def baixar():
        mp3 = b''
        async for pedaco in edge_tts.Communicate(texto, voz).stream():
            if pedaco['type'] == 'audio':
                mp3 += pedaco['data']
        return mp3
    for tentativa in range(4):
        try:
            mp3 = asyncio.run(baixar())
            if mp3:
                pcm = subprocess.run(['ffmpeg', '-loglevel', 'error', '-i', 'pipe:0', '-f', 'f32le', '-ar', '24000',
                                      '-ac', '1', 'pipe:1'], input=mp3, capture_output=True, check=True).stdout
                return np.frombuffer(pcm, np.float32)
        except Exception as erro:
            print('nova tentativa', tentativa + 1, erro, flush=True)
    raise RuntimeError('voz neural falhou: ' + texto[:60])


def principal():
    raiz, n = sys.argv[1].rstrip('/\\'), '%03d' % int(sys.argv[2])
    usar_neural = '--neural' in sys.argv
    falas, capitulos = roteiro(raiz, n)
    saida = f'{raiz}/material/podcast'
    os.makedirs(saida, exist_ok=True)
    nomes = {APRESENTADOR: 'APRESENTADOR', ESPECIALISTA: 'ESPECIALISTA'}
    with open(f'{saida}/aula-{n}-roteiro.txt', 'w', encoding='utf-8') as f:
        for voz, texto, pausa, _ in falas:
            f.write(f'{nomes[voz]}: {texto}\n')
    print('falas', len(falas), 'caracteres', sum(len(t) for _, t, _, _ in falas), flush=True)
    if '--roteiro' in sys.argv:
        return
    import numpy as np
    import soundfile as sf
    taxa, total, tempos = 24000, 0, {}
    if not usar_neural:
        from kokoro_onnx import Kokoro
        k = Kokoro(f'{raiz}/vozes/modelos/kokoro-v1.0.onnx', f'{raiz}/vozes/modelos/voices-v1.0.bin')
    bruto = f'{saida}/aula-{n}.wav'
    anterior = None
    with sf.SoundFile(bruto, 'w', samplerate=taxa, channels=1) as arquivo:
        for i, (voz, texto, pausa, parte) in enumerate(falas):
            tempos[i] = total / taxa
            if usar_neural:
                v = NEURAL_APRESENTADOR if voz == APRESENTADOR else NEURAL_ESPECIALISTA[parte % 2]
                audios = [neural(bloco, v) for bloco in frases(texto, 600)]
            else:
                audios = []
                for bloco in frases(texto):
                    audio, r = k.create(bloco, voice=voz, speed=1.0, lang='pt-br')
                    assert r == taxa
                    audios.append(audio)
            for audio in audios:
                arquivo.write(audio)
                total += len(audio)
            # Pausa um pouco maior na troca de voz, como numa conversa.
            extra = .25 if anterior is not None and anterior != voz else 0
            anterior = voz
            silencio = np.zeros(int((pausa + extra) * taxa), dtype='float32')
            arquivo.write(silencio)
            total += len(silencio)
            if i % 20 == 0:
                print(f'{i}/{len(falas)} {total / taxa / 60:.1f} min', flush=True)
    final = f'{saida}/aula-{n}-podcast-fiel.m4a'
    subprocess.run(['ffmpeg', '-loglevel', 'error', '-y', '-i', bruto, '-af', 'loudnorm=I=-18:TP=-2:LRA=11',
                    '-ar', '24000', '-ac', '1', '-c:a', 'aac', '-b:a', '56k', '-movflags', '+faststart', final],
                   check=True)
    os.remove(bruto)
    json.dump([{'t': round(tempos[i]), 'titulo': nome} for i, nome in capitulos],
              open(f'{saida}/aula-{n}-capitulos.json', 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
    print('PRONTO', final, f'{total / taxa / 60:.1f} min', flush=True)


if __name__ == '__main__':
    principal()
