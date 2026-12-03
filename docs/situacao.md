# Situação em 29/11/2026

**Publicado** em https://psiquiatria.edsonbarrosojr.com.br (Moodle 5.3.1), com HTTPS e redirecionamento verificados externamente.

## Verificado
- Importação: 28 cursos, 100 semanas e 300 sessões. Reexecução criou zero itens.
- `teste_aceitacao.php`: 13 de 13 (ensaio local e servidor).
- `teste-http.sh`: 17 de 17, também pelo endereço público.
- Estrutura do banco conferida. pt_br, America/Sao_Paulo, cadastro público desativado, matrícula manual e por coorte.
- Cron a cada minuto e backup diário agendados. Um backup restaurado em banco isolado.
- Serviços anteriores comparados com a linha de base: rotas do proxy sem alteração.

## Pendente
- Navegação em celular real (conferida só em emulação).
- SMTP (envio de e-mail desligado) e e-mail real do administrador.
- Cópia externa cifrada e recorrente dos backups. Há uma cópia manual fora do servidor.
- Flashcards (H5P) e painel de desempenho além dos relatórios nativos.
- Revisão clínica de todo o conteúdo.

## Conteúdo acadêmico

| Item | Meta | Produzido | Revisado | Importado | Publicado |
| --- | --- | --- | --- | --- | --- |
| Questões comentadas | 3.000 | 80 | 0 | 80 | 80 (só ao autor) |
| Casos fictícios | 200 | 8 | 0 | 8 | 8 (só ao autor) |
| Resumos de estudo | 100 semanas | 8 | 0 | 8 | 8 (só ao autor) |
| Apostilas | 28 cursos | 0 | 0 | modelo vazio | 0 |
| Videoaulas | a definir | 0 | 0 | modelo | 0 |
| Fichas da farmacoteca | a definir | 0 | 0 | glossário vazio | 0 |
| Roteiros de sessão | 300 | 300 | 0 | 300 | 0 |

D01 e D02 foram liberadas, sem revisão clínica, somente para a conta de estudo do autor. Os demais cursos seguem ocultos.

## Curso por módulos (AULAS-120)
- 14 módulos, 120 aulas e 120 questionários com 401 questões, visíveis à conta de estudo do autor.
- Pacote de conteúdo mantido fora do Git, na pasta `conteudo/importado-120-aulas`.
- Revisão parcial com IA: estrutura das 120 aulas, identificadores do PubMed, frases com doses e limites, e gabarito das 401 questões. O restante do texto e a aderência a documentos da ABP não foram conferidos.
- Páginas corrigidas: aulas 4, 9, 12, 25, 28, 33, 37, 45, 49, 50, 51, 59 e 60. Comentários: A045-Q2, A050-Q1 e A118-Q9.
- Simulados: um por módulo (10 questões, 15 min) e um geral (50 questões, 75 min), sorteados do banco.
- Painel "Meu desempenho": notas, simulados, tempo estimado, aulas concluídas, andamento e revisão.
- Texto integral lido (com IA): M03, M04, M05 e M06.
- Texto dos demais módulos ainda não lido.
- Layout: um módulo por página e página "Comece aqui"; conferido no computador e em emulação de celular.
- Sem revisão clínica humana.
- M07 lido, sem erro identificado. Texto integral lido (com IA): M03 a M07.
- Edital TEP 2026.2 consultado: 100 questões, 5 alternativas, 5 horas, mínimo 7,00. Simulado nesse formato, página com programa e bibliografia, e 30 questões inéditas.
- Critérios diagnósticos conferidos com o DSM-5-TR (2023) para as principais durações e limites; sem divergência encontrada nos itens verificados.
- M08 lido, sem erro identificado. Texto integral lido (com IA): M03 a M08.
- Lote 2 de questões inéditas (20).
- Uso da plataforma: somente o autor.
- M09, M10 e M11 lidos (com IA). Corrigidas as aulas 30, 96 e 102 e o comentário A076-Q3. Texto integral lido: M03 a M11.
- Texto das 120 aulas lido (com IA). Corrigidos nesta etapa: norma de atestados (CFM 2.381/2024), brexanolona, formato da prova prática e dados da revisão Cochrane sobre sintomas de primeira ordem. Não houve revisão médica humana.
- CID-11 (capítulo 06, versão MMS de 2018): conferidos por amostragem o prazo de 1 mês da esquizofrenia, o transtorno psicótico agudo e transitório (até 3 meses), o luto prolongado (6 meses) e o TEPT complexo, sem divergência. Número de sintomas depressivos e prazo do transtorno de jogo eletrônico não foram confirmados nesse arquivo.
- Tratado da ABP (2022): conferida só a faixa de litemia, compatível. Não houve comparação ampla com as aulas.
- As 451 questões foram relidas (com IA); corrigidos os enunciados A026-Q3 e A079-Q2. Doses das aulas de psicofarmacologia comparadas com o guia de prescrição de Stahl (6ª ed.), sem divergência que exigisse correção.
- Material gerado: 14 apostilas por módulo, apostila completa, caderno de questões, gabarito, revisão rápida, guia de estudo e flashcards.
- Vídeos selecionados automaticamente nas 120 aulas (título, canal e duração; não assistidos).
- Aprofundamento ("aula completa") escrito para as 120 aulas, com IA, a partir dos capítulos do Tratado da ABP, de trechos de outros livros e de conhecimento do modelo; cerca de 190 mil palavras. Não houve revisão independente nem médica do texto novo. Os erros das aulas antigas apontados nesse processo foram corrigidos em parte, com nota no rodapé de cada aula.
- Banco novo de 312 questões (M03 a M06), escrito com IA e resolvido às cegas por outro agente: 306 concordâncias sem ressalva; as divergências e dúvidas foram analisadas. Sem revisão médica.
- Conferência nas fontes (livros, PubMed, bulas e normas) feita em M01 a M14, por IA; correções e itens não confirmados no relatório `Conferencia-nas-fontes.pdf` (repositório privado). Sem revisão médica ou jurídica humana.

## 01/12/2026

- Banco com 3.025 questões publicadas; o segundo lote (1.638) passou por segunda resolução e decisão das sinalizadas, por IA.
- Conferência nas fontes: 349 correções, 7 pontos em aberto no relatório. Sem revisão médica ou jurídica humana.
- Pendentes de publicação, só no computador do proprietário: minivídeos de farmacologia, tutor, percurso de 100 semanas e trilha integrativa.

## 02/12/2026

- Revisão do curso como aluno: página do módulo com títulos de grupo, 148 questionários com introdução (nº de questões, tempo, tentativas), caso clínico da aula 1 corrigido e dois vídeos em espanhol retirados (aulas 32 e 101).
- Clozapina (aula 18): conferida na bula brasileira do Leponex (Viatris/Mylan, versão AR.04.01.22_VPS): hemograma semanal por 6 meses, quinzenal depois e por 4 semanas após suspender; início só com leucócitos ≥ 3.500/mm³ e neutrófilos totais ≥ 2.000/mm³. O PCDT de 2013 (18 semanas semanais, depois mensal) foi confirmado só por resumos estaduais; o texto oficial não foi lido. Aviso europeu de 2025 sobre revisão do monitoramento não verificado para o Brasil: consultar o Bulário da Anvisa perto da prova.
- Prova prática (aulas 2 e 12): tempos conferidos no Edital nº 2513 de 2026, item 9.4.3 (entrevista até 45 min, redação até 1 h, arguição por escrito até 45 min). Notas de revisão confusas substituídas.
- Não verificado: celular nesta rodada, "Percurso de 100 semanas", "Meu desempenho" com dados reais. Sem revisão médica ou jurídica humana.

## 03/12/2026

- Plugin `local_academia` 1.2: anotações por aula (gravadas no servidor e no aparelho, com junção das versões se dois aparelhos editarem), botão Atualizar (substitui o Ctrl+F5), botão Instalar app e manifesto para instalar no Android. Nova tabela `local_academia_notas`; backup do banco feito antes do upgrade.
- Botão "Explicar com IA" nas anotações (Gemini, OpenAI ou Claude): código pronto e testado só até a mensagem "não configurada"; falta a chave do proprietário (`configurar_ia.php`, lida da entrada padrão e gravada só no banco). Não testado com resposta real de IA.
- Testado em Chromium (computador e celular emulado). Não testado em Android real.
