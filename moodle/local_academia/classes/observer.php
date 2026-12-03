<?php
namespace local_academia;

/**
 * Apaga as anotações de um usuário quando a conta é excluída.
 *
 * @package local_academia
 */
class observer {
    public static function usuario_excluido(\core\event\user_deleted $evento): void {
        global $DB;
        $DB->delete_records('local_academia_notas', ['userid' => $evento->objectid]);
    }
}
