# Academia Digital de Psiquiatria

Projeto independente de formação continuada. As instituições consultadas são referências de pesquisa e desenho curricular. Nenhuma certificação, parceria ou chancela institucional será anunciada.

## Matriz acadêmica

Cem semanas de seis horas, com três sessões de duas horas por semana. As 24 disciplinas ocupam quatro semanas cada. As quatro semanas complementares fecham cada ciclo de seis disciplinas. A dificuldade progride da avaliação inicial ao acompanhamento, à integração assistencial e ao raciocínio longitudinal. Os arquivos CSV registram as semanas e sessões. As colunas de questões e casos representam metas de produção editorial.

| Sessão semanal | Distribuição dos 120 minutos |
| --- | --- |
| Fundamentos | 45 min de aula, 45 min de leitura guiada e 30 min de recuperação ativa |
| Aplicação | 20 min de discussão inicial, 70 min de prática com vinhetas e 30 min de devolutiva |
| Avaliação | 45 min de questões, 45 min de revisão comentada e 30 min de síntese |

## Implementação no Moodle

| Entrega | Implementação proposta |
| --- | --- |
| 24 disciplinas e quatro integrações | Cursos com seções semanais, atividades rastreadas e liberação por coorte |
| Apostilas, videoaulas e materiais acessíveis | Livro e Página para texto navegável, arquivos originais, transcrição e legenda em vídeo |
| Questões comentadas e simulados | Banco organizado por objetivo e dificuldade, importação Moodle XML, feedback por alternativa e revisão de notas |
| Flashcards | H5P, após confirmar a biblioteca compatível e a conclusão de atividade |
| Farmacoteca | Glossário com fonte, data de revisão, interações, alertas e limites de extrapolação |
| Hospital virtual | Lições ramificadas com casos fictícios, decisões, consequências e devolutiva |
| Biblioteca científica | Coleção de links institucionais, DOI, versão, tipo de evidência e indicação de licença |
| Desempenho | Conclusão de atividades, boletim, relatórios de quiz e progresso por curso |

## Produção editorial

Cada questão precisa de objetivo, enunciado original, gabarito, comentário das alternativas e referência. Cada caso precisa de objetivos, vinheta fictícia, evolução, questões de decisão e debriefing. Manter versão, autor, revisor clínico, data e fonte por item. Depósitos devem conter texto original ou conteúdo de licença compatível com atribuição. Vincular publicações externas quando o direito de redistribuição não estiver documentado. Materiais de maior risco clínico exigem validação antes de aparecer ao aluno. O calendário curricular está montado. Apostilas, vídeos, banco e casos permanecem metas de produção.

## Referências iniciais verificadas

- Desenho curricular e formação clínica. [IPq HCFMUSP](https://ipqhc.org.br/ensino/pos-graduacao/residencia-medica/)
- Contexto institucional de ensino. [Faculdade de Ciências Médicas da Santa Casa de São Paulo](https://fcmsantacasasp.edu.br/vemprasanta/processo-seletivo-e-matricula-psiquiatria/)
- Contexto brasileiro. [Diretrizes ABP](https://www.abp.org.br/diretrizes)
- Saúde mental e atenção não especializada. [OMS mhGAP, 3ª edição](https://www.who.int/publications-detail-redirect/9789240084278)
- Depressão em adultos. [NICE NG222](https://www.nice.org.uk/guidance/ng222)

A fonte primária oficial da UNIFESP e as diretrizes específicas de cada disciplina ainda precisam ser curadas. Páginas de programas institucionais servem ao desenho curricular. Recomendações clínicas exigem a diretriz ou estudo aplicável.

## Infraestrutura e liberação

1. Identificar serviços, proxy, dependências, volumes, portas, capacidade disponível e autoridade DNS por leitura. Registrar respostas e estado dos serviços existentes antes da mudança.
2. Validar backup prévio dos componentes afetados, incluindo cópias consistentes das bases existentes que a intervenção possa impactar. Documentar retenção, integridade e caminho de restauração. Usar recursos já contratados.
3. Usar Moodle 5.3 LTS com a atualização estável de segurança disponível na instalação e versões compatíveis de PHP e banco. Se o inventário confirmar Docker e capacidade, usar projeto isolado, volumes próprios, banco sem porta publicada e aplicação em loopback. Conectar ao proxy existente conforme sua configuração real. Servir somente o diretório public do Moodle. [Versões](https://moodledev.io/general/releases) · [Requisitos](https://moodledev.io/general/releases/5.3)
4. Testar em acesso restrito antes de liberar. Verificar cron, backup e restauração do Moodle, instalação de idioma, fuso, autenticação, autorização por papel, acesso anônimo, armazenamento protegido, matrícula, conclusão, quiz, notas e navegação móvel. Manter cursos em produção editorial ocultos.
5. Publicar somente o novo subdomínio e emitir certificado gratuito pelo mecanismo compatível com o proxy em uso. Verificar redirecionamento, certificado, login e fluxo do aluno externamente. Repetir as verificações dos serviços anteriores. Em falha, reverter apenas as alterações da Academia e preservar seus volumes.
6. Configurar rotinas de backup consistentes do banco, arquivos e configuração, com restauração ensaiada. Guardar cópias protegidas em armazenamento mensal já disponível, se houver. Conferir cota e banda antes de disponibilizar vídeos.

## Revisão do kit de instalação existente

O ZIP anterior foi inspecionado e contém Dockerfile, Compose, PHP, proxy de exemplo e scripts de diagnóstico. Ele não foi executado. Antes de aplicar, verificar a versão exata upstream, resolver os caminhos reais do CLI e do roteamento, limitar o proxy ao vhost correto e conferir ambiente, capacidade e prefixo DNS. O exemplo Nginx é HTTP e precisa de adaptação ao método de TLS efetivamente disponível. A instalação ainda depende de acesso autorizado ao VPS.
