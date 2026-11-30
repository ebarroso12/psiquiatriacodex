# Retomada da revisão do lote N

Use este registro na próxima sessão de trabalho, inclusive se o Claude Code voltar a assumir o projeto. As respostas, questões e divergências ficam na área privada indicada no registro local de progresso. O repositório público recebe apenas código, testes sintéticos e documentação de operação.

## Ponto de partida

- Os 13 arquivos N01–N13 somam 1.638 questões novas. Os arquivos M locais somam 936. A contagem histórica de 1.387 publicadas ainda precisa ser reconciliada com o Moodle. O total projetado após a nova importação é 3.025.
- O lote passou na validação de formato. A resolução às cegas está em curso. O lote aguarda correção das divergências, revisão clínica e teste de integração.
- Há 36 itens remanescentes da conferência anterior. Mantenha a triagem separada da resolução às cegas e confira fontes primárias. A lista de cursos da Manole depende do proprietário.

## Continuidade

1. Leia a planilha ou registro de cobertura privado para localizar o primeiro ID pendente em cada caderno. Solucionadores devem receber somente o caderno sem gabarito e seu arquivo de respostas, sem o GIFT ou o relatório de comparação.
2. Registre uma linha por ID, como `B001-09 C`, com `DUVIDA` para ressalvas ou `?` quando não houver resposta. Gere o caderno com `python scripts/banco-questoes.py cegar PASTA N01 CADERNO`.
3. Compare em separado com `python scripts/banco-questoes.py comparar PASTA N01 RESPOSTAS`. O contador de cobertura inclui respostas divergentes e dúvidas. Registre a resolução de cada divergência e valide o banco novamente.
4. Preserve os diffs locais de importação, sincronização e geração de PDF. Verifique em homologação o número de slots, a reexecução e a recuperação após importação parcial. Regere as apostilas após a revisão. Antes de publicar no Moodle, valide acesso, backup restaurável e linha de base.

