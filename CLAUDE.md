# Academia Digital de Psiquiatria

Moodle 5.3 LTS em Docker, atrás de proxy reverso. Formação continuada independente: não anunciar certificação, parceria, chancela ou "pós-graduação" sem instituição credenciada.

Para retomar o trabalho interrompido, leia [Retomada da revisão do lote N](docs/RETOMADA-LOTE-N.md) e confira o registro privado de cobertura antes de distribuir revisões ou atualizar a plataforma.

## Regras
- Repositório público. Nunca versionar IP, hostname, inventário, endereços internos, logs completos, dumps, `.env` real, senhas ou chaves. Parâmetros reais ficam na pasta local `operacao-local`.
- Antes de alterar o servidor: inventário em leitura, backup verificado do que será afetado, comparação com a linha de base depois.
- Não reiniciar nem reinstalar o servidor. Não usar `docker compose down -v`.
- Conteúdo sem revisão clínica fica oculto ao aluno. Registrar item, versão, revisor e fonte em `conteudo/REGISTRO.csv`.
- Mudanças por branch e PR. Sem force push.

## Comandos (no servidor, a partir da raiz do projeto)
- `bash scripts/instalar.sh` instala, configura e importa (reexecutável).
- `docker compose -f deploy/compose.yaml exec -T --user www-data moodle php /opt/academia/cli/teste_aceitacao.php`
- `bash scripts/backup.sh` e `bash scripts/testar-restauracao.sh <pasta>`
- `pwsh ./Validar-Curriculo.ps1` confere a matriz.
