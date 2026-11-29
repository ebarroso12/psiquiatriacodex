# Operação da Academia

## Evidências da preparação

- Dois ZIPs extraídos localmente e kit lido. Scripts do kit permanecem preliminares.
- Validador executado com sucesso no PowerShell. Conferiu 24 disciplinas, quatro complementares, 100 semanas, 300 sessões de 120 minutos, 600 horas e metas de 3.000 questões e 200 casos.
- O teste SSH estrito recebeu `Permission denied` na abertura da conexão, antes da verificação da chave do host e da autenticação. Edição de DNS, inventário, confirmação de RAM, alterações no VPS e testes de aluno seguem pendentes.
- Moodle 5.3.1 LTS é o patch estável confirmado em 29/11/2026. Revalidar na implantação. [Versões Moodle](https://moodledev.io/general/releases) · [Requisitos 5.3](https://moodledev.io/general/releases/5.3).
- Questões e casos produzidos, revisados e importados nesta execução: zero em cada etapa. Estrutura acadêmica ainda sem importação no Moodle.

## Instalação condicionada ao inventário

1. Confirmar impressão digital SSH no console da Hostinger se não houver registro confiável. Inventariar capacidade, portas, firewall, proxy, serviços, containers, bancos e volumes. Guardar a linha de base de disponibilidade e a lista de componentes afetados em local privado.
2. Para cada componente afetado, salvar configurações e volumes com permissões e metadados. Usar backup nativo consistente de cada banco. Conferir tamanho e checksum, restaurar em destino isolado e registrar caminho, data e resultado. Manter cópia protegida.
3. Se Docker for adequado, usar o projeto Compose da Academia com volumes próprios. Conferir se o proxy alcança o endereço interno sem expor o banco. O kit supõe proxy no host e porta 18083 livre. Conferir namespace e controle do proxy antes de aplicar o exemplo Nginx. Servir somente `public` e validar a localização do instalador e do cron no código da release. O caminho antigo `admin/cli` no README do kit requer correção para o layout com `public`.
4. Confirmar PHP 64 bits, extensões exigidas incluindo sodium, `max_input_vars >= 5000`, MariaDB 11.4 ou versão compatível e caminho de `moodledata` fora do DocumentRoot. Testar em acesso restrito. Configurar pt_br, America/Sao_Paulo, conclusão, cron, matrícula controlada e cadastro público desativado.
5. Na importação, usar o código da matriz como identificador estável do curso e usar os números da semana e da sessão como identificadores estáveis no curso. Executar duas vezes em homologação, conferir contagens e manter oculto o material em revisão. Testar acesso anônimo e papéis, matrícula, conteúdo oculto, conclusão, quiz, feedback, notas e celular.
6. Identificar autoridade DNS. Aplicar apenas o registro do subdomínio e integrar TLS gratuito ao proxy confirmado. Conferir externamente DNS, TLS, redirecionamento, login e percurso de aluno. Repetir verificações da linha de base.

## Manutenção e reversão

- Monitorar última execução e duração do cron, erros de tarefas, memória, espaço em disco e validade do certificado. Validar cada atualização em ambiente restrito antes de aplicar.
- Fazer backup recorrente do banco, de moodledata e da configuração. Coordenar a janela de backup para manter o banco e os arquivos no mesmo ponto lógico. Proteger configuração e dumps. Ensaiar periodicamente a restauração em instância isolada e conferir login, matrícula, atividade e acesso a um arquivo restaurado.
- Para reverter, retirar apenas a rota e o registro DNS da Academia, se tiverem sido criados. Desativar seu agendamento e parar somente seu projeto Compose, preservando volumes. Validar a configuração do proxy antes de recarregar e repetir a linha de base.

