<?php
defined('MOODLE_INTERNAL') || die();

function xmldb_local_academia_upgrade(int $oldversion): bool {
    // A tabela de anotações (local_academia_notas) vem de db/install.xml; aqui só se cria em bancos já instalados.
    global $DB;
    if ($oldversion < 2026120303) {
        $dbman = $DB->get_manager();
        $tabela = new xmldb_table('local_academia_notas');
        if (!$dbman->table_exists($tabela)) {
            $tabela->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE);
            $tabela->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL);
            $tabela->add_field('aula', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL);
            $tabela->add_field('texto', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL);
            $tabela->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $tabela->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $tabela->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $tabela->add_index('usuario_aula', XMLDB_INDEX_UNIQUE, ['userid', 'aula']);
            $dbman->create_table($tabela);
        }
        upgrade_plugin_savepoint(true, 2026120303, 'local', 'academia');
    }
    return true;
}
