<?php
// Cria ou remove uma conta temporária de aluno para o teste HTTP. A senha vem do stdin.
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->dirroot . '/user/lib.php');
\core\session\manager::set_user(get_admin());

[$acao, $nome] = [$argv[1] ?? '', $argv[2] ?? ''];
if (!preg_match('/^httpteste[a-z0-9]{6,}$/', $nome)) {
    cli_error('Nome de conta de teste inválido.');
}
if ($acao === 'criar') {
    user_create_user((object)['username' => $nome, 'password' => trim(fgets(STDIN)), 'firstname' => 'Teste',
        'lastname' => 'HTTP', 'email' => "$nome@exemplo.invalid", 'auth' => 'manual', 'confirmed' => 1,
        'mnethostid' => $CFG->mnet_localhost_id], true, false);
} else if ($acao === 'remover') {
    if ($u = $DB->get_record('user', ['username' => $nome, 'deleted' => 0])) {
        delete_user($u);
    }
} else {
    cli_error('Uso: usuario_teste.php criar|remover nome');
}
