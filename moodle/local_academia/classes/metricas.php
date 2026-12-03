<?php
namespace local_academia;

/**
 * Métricas de estudo de um usuário no curso de aulas.
 *
 * @package local_academia
 */
class metricas {
    /** Intervalo máximo entre duas ações para contarem como o mesmo período de estudo. */
    public const PAUSA = 1800;
    /** Nota abaixo da qual o questionário entra na lista de revisão. */
    public const META = 70;

    /**
     * Soma, por dia, os intervalos entre ações consecutivas que não passem da pausa máxima.
     *
     * @param int[] $instantes carimbos de tempo em ordem crescente
     * @return int[] segundos por dia (chave AAAA-MM-DD)
     */
    public static function tempo_por_dia(array $instantes, \DateTimeZone $fuso, int $pausa = self::PAUSA): array {
        $dias = [];
        $anterior = null;
        foreach ($instantes as $t) {
            $dia = (new \DateTime('@' . $t))->setTimezone($fuso)->format('Y-m-d');
            $dias[$dia] = $dias[$dia] ?? 0;
            if ($anterior !== null && $t - $anterior <= $pausa) {
                $diaanterior = (new \DateTime('@' . $anterior))->setTimezone($fuso)->format('Y-m-d');
                $dias[$diaanterior] = ($dias[$diaanterior] ?? 0) + ($t - $anterior);
            }
            $anterior = $t;
        }
        return $dias;
    }

    /** Dias seguidos com atividade, contando até hoje ou ontem. */
    public static function sequencia(array $dias, \DateTimeImmutable $hoje): int {
        $cursor = isset($dias[$hoje->format('Y-m-d')]) ? $hoje : $hoje->modify('-1 day');
        $n = 0;
        while (isset($dias[$cursor->format('Y-m-d')])) {
            $n++;
            $cursor = $cursor->modify('-1 day');
        }
        return $n;
    }

    public static function coletar(int $userid): ?array {
        global $DB;
        $curso = $DB->get_record('course', ['idnumber' => 'AULAS-120']);
        if (!$curso) {
            return null;
        }
        $fuso = \core_date::get_user_timezone_object();

        $atividades = $DB->get_records_sql("SELECT cm.id, cm.idnumber, cm.instance, s.section, s.name AS secao,
                    COALESCE(p.name, q.name) AS nome
                FROM {course_modules} cm
                JOIN {course_sections} s ON s.id = cm.section
                JOIN {modules} m ON m.id = cm.module
           LEFT JOIN {page} p ON m.name = 'page' AND p.id = cm.instance
           LEFT JOIN {quiz} q ON m.name = 'quiz' AND q.id = cm.instance
               WHERE cm.course = ? AND cm.deletioninprogress = 0 AND " . $DB->sql_like('cm.idnumber', '?') . "
            ORDER BY s.section, cm.idnumber", [$curso->id, 'A120-%-%']);

        $lidas = $DB->get_records_sql_menu("SELECT c.coursemoduleid, c.timemodified
                FROM {course_modules_completion} c
                JOIN {course_modules} cm ON cm.id = c.coursemoduleid
               WHERE c.userid = ? AND cm.course = ? AND c.completionstate > 0", [$userid, $curso->id]);

        $linhas = $DB->get_records_sql("SELECT a.id, a.quiz, a.timefinish, a.sumgrades, q.sumgrades AS maximo
                FROM {quiz_attempts} a
                JOIN {quiz} q ON q.id = a.quiz
               WHERE a.userid = ? AND q.course = ? AND a.preview = 0 AND a.state = 'finished'
            ORDER BY a.timefinish, a.id", [$userid, $curso->id]);

        $quizzes = [];
        $modulos = [];
        $aulas = ['total' => 0, 'feitas' => 0];
        $conclusoes = [];
        $simulados = [];
        foreach ($atividades as $a) {
            $tipo = preg_match('/^A120-([PQ])-\d+$/', $a->idnumber, $m) ? $m[1] : null;
            if (preg_match('/^A120-S-/', $a->idnumber)) {
                $simulados[(int)$a->instance] = $a->nome;
                continue;
            }
            if (!$tipo) {
                continue;
            }
            $s = (int)$a->section;
            $modulos[$s] ??= ['nome' => $a->secao, 'aulas' => 0, 'lidas' => 0, 'quizzes' => 0, 'respondidos' => 0,
                'notas' => []];
            if ($tipo === 'P') {
                $aulas['total']++;
                $modulos[$s]['aulas']++;
                if (isset($lidas[$a->id])) {
                    $aulas['feitas']++;
                    $modulos[$s]['lidas']++;
                    $conclusoes[] = (int)$lidas[$a->id];
                }
            } else {
                $modulos[$s]['quizzes']++;
                $quizzes[(int)$a->instance] = ['cmid' => (int)$a->id, 'nome' => $a->nome, 'modulo' => $s,
                    'melhor' => null];
            }
        }

        $tentativas = [];
        $provas = [];
        foreach ($linhas as $t) {
            if (isset($simulados[(int)$t->quiz]) && (float)$t->maximo > 0) {
                $provas[] = ['quando' => (int)$t->timefinish, 'nome' => $simulados[(int)$t->quiz],
                    'nota' => round(100 * (float)$t->sumgrades / (float)$t->maximo, 1)];
                continue;
            }
            if (!isset($quizzes[(int)$t->quiz]) || (float)$t->maximo <= 0) {
                continue;
            }
            $nota = round(100 * (float)$t->sumgrades / (float)$t->maximo, 1);
            $q = &$quizzes[(int)$t->quiz];
            $q['melhor'] = max($q['melhor'] ?? 0, $nota);
            $tentativas[] = ['quando' => (int)$t->timefinish, 'nota' => $nota, 'nome' => $q['nome']];
            unset($q);
        }
        $revisar = [];
        $melhores = [];
        foreach ($quizzes as $q) {
            if ($q['melhor'] === null) {
                continue;
            }
            $melhores[] = $q['melhor'];
            $modulos[$q['modulo']]['respondidos']++;
            $modulos[$q['modulo']]['notas'][] = $q['melhor'];
            if ($q['melhor'] < self::META) {
                $revisar[] = $q;
            }
        }
        usort($revisar, fn($a, $b) => $a['melhor'] <=> $b['melhor']);

        // Tempo estimado a partir do registro de ações do Moodle, nos cursos da Academia.
        $cursos = $DB->get_fieldset_select('course', 'id', $DB->sql_like('idnumber', '?') . ' OR idnumber = ?',
            ['ACAD-%', 'AULAS-120']);
        [$dentro, $parametros] = $DB->get_in_or_equal($cursos);
        $instantes = [];
        $rs = $DB->get_recordset_sql("SELECT id, timecreated FROM {logstore_standard_log}
            WHERE userid = ? AND courseid $dentro ORDER BY timecreated, id", array_merge([$userid], $parametros));
        foreach ($rs as $r) {
            $instantes[] = (int)$r->timecreated;
        }
        $rs->close();
        $dias = self::tempo_por_dia($instantes, $fuso);

        $hoje = new \DateTimeImmutable('today', $fuso);
        $segunda = $hoje->modify('-' . ((int)$hoje->format('N') - 1) . ' days');
        $semanas = [];
        for ($i = 11; $i >= 0; $i--) {
            $inicio = $segunda->modify("-$i weeks");
            $fim = $inicio->modify('+7 days')->format('Y-m-d');
            $de = $inicio->format('Y-m-d');
            $segundos = 0;
            foreach ($dias as $dia => $s) {
                if ($dia >= $de && $dia < $fim) {
                    $segundos += $s;
                }
            }
            $feitas = count(array_filter($conclusoes,
                fn($t) => (new \DateTime('@' . $t))->setTimezone($fuso)->format('Y-m-d') < $fim));
            $semanas[] = ['rotulo' => $inicio->format('d/m'), 'minutos' => (int)round($segundos / 60),
                'aulas' => $feitas];
        }

        return [
            'curso' => (int)$curso->id,
            'aulas' => $aulas,
            'quizzes' => ['total' => count($quizzes), 'feitos' => count($melhores)],
            'media' => $melhores ? round(array_sum($melhores) / count($melhores), 1) : null,
            'tentativas' => $tentativas,
            'simulados' => $provas,
            'modulos' => $modulos,
            'revisar' => $revisar,
            'semanas' => $semanas,
            'minutos_total' => (int)round(array_sum($dias) / 60),
            'minutos_semana' => $semanas[11]['minutos'],
            'sequencia' => self::sequencia($dias, $hoje),
        ];
    }
}
