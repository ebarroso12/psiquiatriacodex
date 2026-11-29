ACADEMIA — KIT PRELIMINAR, NÃO TESTADO EM VPS
1. Execute bash 01-diagnostico.sh, sem sudo se possível. Revise e envie o resultado sem informações sensíveis.
2. Faça backup prévio das aplicações existentes. Não reinstale o sistema. Confirme Docker, espaço, memória e proxy existentes antes de prosseguir. Não instale Docker automaticamente em servidor desconhecido.
3. Em diretório novo e privado, execute sudo bash 02-preparar.sh. Não compartilhe .env ou config.php.
4. Após revisão, execute sudo docker compose up -d --build. Verifique docker compose ps e logs. As portas públicas não são alteradas. A imagem usa tag Moodle v5.3.1; verifique atualizações de segurança e disponibilidade antes de instalar.
5. Instale o esquema usando sudo docker compose exec --user www-data moodle php admin/cli/install_database.php --help. Em seguida use o instalador interativo conforme as opções exibidas (nome completo Academia Digital de Psiquiatria; idioma pt_br; administrador com senha forte). Se o CLI exigir senha como argumento, evite registrar em histórico. Confira o caminho admin/cli na versão baixada.
6. DNS: crie somente A do subdomínio psiquiatria para IPv4 do VPS. Não altere registros do domínio principal. Se houver AAAA incorreto, ajuste apenas o subdomínio. 
7. Proxy: use o proxy já existente. nginx.conf.example é apenas modelo para Nginx no host. Não aplique se usar Traefik, Caddy, Apache ou painel gerenciado. Teste nginx -t antes de recarregar. Em Nginx com Certbot já instalado, após configurar DNS e vhost: sudo certbot --nginx -d psiquiatria.edsonbarrosojr.com.br. Revise alterações e teste HTTPS. Não exponha a instalação antes de configurar administrador.
8. Cron: depois da instalação, rode sudo docker compose exec -T --user www-data moodle php admin/cli/cron.php. Agende a cada minuto no crontab root com caminho absoluto do diretório: * * * * * cd /CAMINHO/academia && docker compose exec -T --user www-data moodle php admin/cli/cron.php >> /var/log/academia-cron.log 2>&1 . Configure rotação de logs.
9. Backups: agende dump MariaDB e cópia consistente de moodledata e config.php; mantenha cópia criptografada fora do VPS e teste restauração. Não use docker compose down -v.
10. Ative conclusão, idioma pt_br, fuso America/Sao_Paulo, desative cadastro público, teste login e simulados. Conteúdo acadêmico não incluído neste kit.
Rollback do serviço novo: docker compose stop (preserva volumes); reverta somente vhost/DNS novo se necessário.
Documentação: https://download.moodle.org/releases/latest/ e https://docs.moodle.org/503/en/Installing_Moodle
