<?php
namespace local_academia\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Guarda a anotação pessoal de cada aluno em cada aula e declara o envio opcional do texto à IA.
 *
 * @package local_academia
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\plugin\provider,
    \core_privacy\local\request\core_userlist_provider {

    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('local_academia_notas', [
            'userid' => 'privacy:metadata:notas:userid',
            'aula' => 'privacy:metadata:notas:aula',
            'texto' => 'privacy:metadata:notas:texto',
            'timemodified' => 'privacy:metadata:notas:timemodified',
        ], 'privacy:metadata:notas');
        $collection->add_external_location_link('ia', ['texto' => 'privacy:metadata:ia:texto'], 'privacy:metadata:ia');
        $collection->add_user_preference('local_academia_ia', 'privacy:metadata:preferencia');
        return $collection;
    }

    public static function get_contexts_for_userid(int $userid): contextlist {
        $lista = new contextlist();
        global $DB;
        if ($DB->record_exists('local_academia_notas', ['userid' => $userid])) {
            $lista->add_system_context();
        }
        return $lista;
    }

    public static function get_users_in_context(userlist $lista): void {
        if ($lista->get_context() instanceof \context_system) {
            $lista->add_from_sql('userid', 'SELECT userid FROM {local_academia_notas}', []);
        }
    }

    public static function export_user_data(approved_contextlist $lista): void {
        global $DB;
        $usuario = $lista->get_user();
        $dados = [];
        foreach ($DB->get_records('local_academia_notas', ['userid' => $usuario->id], 'aula') as $n) {
            $dados[] = ['aula' => $n->aula, 'texto' => $n->texto, 'modificado' => \core_privacy\local\request\transform::datetime($n->timemodified)];
        }
        if ($dados) {
            writer::with_context(\context_system::instance())->export_data(['Academia', 'Anotações'], (object)['anotacoes' => $dados]);
        }
        writer::export_user_preference('local_academia', 'local_academia_ia', get_user_preferences('local_academia_ia', '', $usuario->id),
            get_string('privacy:metadata:preferencia', 'local_academia'));
    }

    public static function delete_data_for_all_users_in_context(\context $contexto): void {
        global $DB;
        if ($contexto instanceof \context_system) {
            $DB->delete_records('local_academia_notas');
        }
    }

    public static function delete_data_for_user(approved_contextlist $lista): void {
        global $DB;
        $DB->delete_records('local_academia_notas', ['userid' => $lista->get_user()->id]);
    }

    public static function delete_data_for_users(approved_userlist $lista): void {
        global $DB;
        if ($lista->get_context() instanceof \context_system && $lista->get_userids()) {
            [$em, $params] = $DB->get_in_or_equal($lista->get_userids());
            $DB->delete_records_select('local_academia_notas', "userid $em", $params);
        }
    }
}
