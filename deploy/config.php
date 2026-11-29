<?php
// Sem segredos: todos os valores vêm do ambiente do container.
unset($CFG);
global $CFG;
$CFG = new stdClass();
$CFG->dbtype    = 'mariadb';
$CFG->dblibrary = 'native';
$CFG->dbhost    = 'db';
$CFG->dbname    = 'academia';
$CFG->dbuser    = 'academia';
$CFG->dbpass    = getenv('DB_PASSWORD');
$CFG->prefix    = 'mdl_';
$CFG->dboptions = ['dbcollation' => 'utf8mb4_unicode_ci'];
$CFG->wwwroot   = getenv('MOODLE_WWWROOT');
$CFG->dataroot  = '/var/moodledata';
$CFG->admin     = 'admin';
$CFG->directorypermissions = 02770;
$CFG->sslproxy  = true;
$CFG->routerconfigured = true;
// Apenas o proxy confiável alcança o container: usar X-Forwarded-For para o IP do cliente.
$CFG->getremoteaddrconf = 1;
// E-mail desligado até haver SMTP configurado.
$CFG->noemailever = getenv('MOODLE_EMAIL_ENABLED') !== '1';
require_once(__DIR__ . '/lib/setup.php');
