<?php
// Configuração institucional da Academia. Reexecutável.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
\core\session\manager::set_user(get_admin());

if (!get_string_manager()->translation_exists('pt_br', false)) {
    (new \tool_langimport\controller())->install_languagepacks(['pt_br']);
    get_string_manager()->reset_caches();
}
if (!get_string_manager()->translation_exists('pt_br', false)) {
    cli_error('Pacote pt_br não instalado.');
}

$valores = [
    'lang' => 'pt_br',
    'timezone' => 'America/Sao_Paulo',
    'forcetimezone' => 'America/Sao_Paulo',
    'country' => 'BR',
    'enablecompletion' => 1,
    'enableavailability' => 1,
    'registerauth' => '',          // Cadastro público desativado.
    'authpreventaccountcreation' => 1,
    'auth' => '',                  // Somente contas manuais criadas pela administração.
    'guestloginbutton' => 0,
    'autologinguests' => 0,
    'forcelogin' => 1,
    'forceloginforprofiles' => 1,
    'opentowebcrawlers' => 0,
    'allowindexing' => 2,
    'cookiesecure' => 1,
    'cookiehttponly' => 1,
    'passwordpolicy' => 1,
    'minpasswordlength' => 12,
    'lockoutthreshold' => 5,
    'lockoutwindow' => 1800,
    'lockoutduration' => 1800,
    'enablewebservices' => 0,
    'enablemobilewebservice' => 0,
    'enrol_plugins_enabled' => 'manual,cohort', // Matrícula controlada.
];
foreach ($valores as $nome => $valor) {
    set_config($nome, $valor);
}
mtrace('Configuração aplicada.');
