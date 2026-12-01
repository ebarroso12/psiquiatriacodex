# Retomada da revisão do lote N

**Atualização de 01/12/2026 (Claude Code, a pedido do proprietário):** as 150 questões que seguiam sinalizadas foram decididas (13 mantidas, 136 corrigidas, 1 substituída), somadas às 11 correções do Codex e a ajustes anteriores. O lote N foi publicado. A revisão foi feita por IA, sem revisão clínica humana. O texto abaixo é o registro histórico.

Use este registro na próxima sessão de trabalho, inclusive se o Claude Code voltar a assumir o projeto. As respostas, questões e divergências ficam na área privada indicada no registro local de progresso. O repositório público recebe apenas código, testes sintéticos e documentação de operação.

## Ponto de partida

- Os 13 arquivos N01–N13 somam 1.638 questões novas. Os arquivos M locais somam 936. A contagem histórica de 1.387 publicadas ainda precisa ser reconciliada com o Moodle. O total projetado após a nova importação é 3.025.
- O lote passou na validação de formato. Os 13 cadernos foram resolvidos às cegas: 1.638 respostas registradas, 1.471 concordâncias sem ressalva e 167 questões com divergência ou dúvida. O próximo passo é decidir esses 167 itens e preparar correções. Há propostas privadas para as nove sinalizações de N01 e N02 e para três itens prioritários de N03/N04. Os originais aguardam revisão e teste de integração.
- A fila da auditoria anterior contém 36 itens. Seis receberam fonte primária e nota de conferência, com aplicação à aula ainda pendente. Os outros 30 aguardam pesquisa. A lista de cursos da Manole depende do proprietário.
- O SSH voltou a falhar antes da autenticação. A publicação no Moodle segue condicionada à conectividade, ao inventário, ao backup restaurável e à homologação.

## Continuidade

1. Leia `conteudo-privado/revisao-cega-lote-n/COBERTURA.md` na área de trabalho local. Em `comparacoes/` estão os relatórios por caderno e as propostas iniciais de N01/N02. As propostas clínicas de N03/N04 estão em `PROPOSTAS-PRIORITARIAS.md`. A fila da auditoria anterior está em `conteudo-privado/auditoria-terceira-rodada/pendencias.csv`.
2. Registre uma linha por ID, como `B001-09 C`, com `DUVIDA` para ressalvas ou `?` quando não houver resposta. Gere o caderno com `python scripts/banco-questoes.py cegar PASTA N01 CADERNO`.
3. Compare em separado com `python scripts/banco-questoes.py comparar PASTA N01 RESPOSTAS`. O contador de cobertura inclui respostas divergentes e dúvidas. Registre a resolução de cada divergência e valide o banco novamente.
4. Preserve os diffs locais de importação, sincronização e geração de PDF. Verifique em homologação o número de slots, a reexecução e a recuperação após importação parcial. Regere as apostilas após a revisão. Antes de publicar no Moodle, valide acesso, backup restaurável e linha de base.
