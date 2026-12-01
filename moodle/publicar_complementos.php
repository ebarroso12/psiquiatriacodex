<?php
// Publica recursos de estudo (mod_resource, arquivo principal index.html e anexos) na seção 0 do curso AULAS-120,
// a partir de /opt/academia/conteudo/complementos/{antipsicoticos,integrativa,tutor,percurso,manole,ajuda}.
// Nos arquivos de texto, {{A120:idnumber}} vira a URL da atividade (ou do curso, com AULAS-120) e
// {{A120:idnumber/caminho}} vira a URL de um arquivo de um destes recursos.
// Reexecutável: só grava quando algum arquivo muda.
// uso: publicar_complementos.php [--conferir]   (--conferir valida tudo sem gravar)
define('CLI_SCRIPT', true);
require('/opt/moodle/config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/filelib.php');
require_once(__DIR__ . '/lib_academia.php');

const ACADEMIA_TEXTO = ['html', 'js', 'css', 'json'];
const ACADEMIA_BINARIO = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'pdf', 'mp3', 'mp4', 'webm', 'vtt',
    'csv', 'txt', 'woff', 'woff2'];
const ACADEMIA_MARCA = '/\{\{A120:([A-Za-z0-9._-]+)((?:\/[A-Za-z0-9._-]+)*)\}\}/';
// Atividades que podem não existir ainda: o link passa a apontar para o curso, com aviso.
const ACADEMIA_OPCIONAIS = ['A120-FARMACOLOGIA-VISUAL'];

$pasta = '/opt/academia/conteudo/complementos';
$recursos = [
    'A120-ANTIPSICOTICOS' => ['pasta' => 'antipsicoticos', 'nome' => 'Antipsicóticos: guia completo'],
    'A120-INTEGRATIVA' => ['pasta' => 'integrativa', 'nome' => 'Psiquiatria integrativa'],
    'A120-TUTOR' => ['pasta' => 'tutor', 'nome' => 'Dr.Psiqui: busca de estudo nas aulas'],
    'A120-PERCURSO' => ['pasta' => 'percurso', 'nome' => 'Percurso de 100 semanas'],
    'A120-MANOLE' => ['pasta' => 'manole', 'nome' => 'Meus cursos da Manole e onde estudar junto'],
    'A120-AJUDA' => ['pasta' => 'ajuda', 'nome' => 'Ajuda: como estudar aqui'],
];
$conferir = in_array('--conferir', $argv ?? [], true);
if (array_diff(array_slice($argv ?? [], 1), ['--conferir'])) {
    cli_error('uso: publicar_complementos.php [--conferir]');
}

/** Resolve um caminho relativo dentro do recurso. Retorna null se sair da raiz. */
function academia_caminho(string $origem, string $relativo): ?string {
    $partes = str_contains($origem, '/') ? explode('/', dirname($origem)) : [];
    foreach (explode('/', $relativo) as $parte) {
        if ($parte === '..') {
            if (!$partes) {
                return null;
            }
            array_pop($partes);
        } else if ($parte !== '' && $parte !== '.') {
            $partes[] = $parte;
        }
    }
    return implode('/', $partes);
}

/** Converte os links antigos entre pastas (../tutor/index.html?tema=x) em marcas. */
function academia_marcar(string $texto): string {
    $mapa = ['integrativa' => 'A120-INTEGRATIVA', 'psiquiatria-integrativa' => 'A120-INTEGRATIVA',
        'tutor' => 'A120-TUTOR', 'percurso' => 'A120-PERCURSO', 'farmacologia-visual' => 'A120-FARMACOLOGIA-VISUAL'];
    $padrao = '~\b(href=)(["\'])(?:\.\./)+(' . implode('|', array_keys($mapa)) .
        ')/([A-Za-z0-9._/-]*)(?:\?([^"\'#]*))?(#[^"\']*)?\2~';
    return preg_replace_callback($padrao, function (array $m) use ($mapa) {
        $arquivo = in_array($m[4], ['', 'index.html'], true) ? '' : '/' . $m[4];
        // O redirecionamento do Moodle descarta a consulta, mas preserva o fragmento.
        $fragmento = $m[6] ?? '';
        if ($fragmento === '' && ($m[5] ?? '') !== '') {
            $fragmento = '#' . $m[5];
        }
        return $m[1] . $m[2] . '{{A120:' . $mapa[$m[3]] . $arquivo . '}}' . $fragmento . $m[2];
    }, $texto);
}

/**
 * Estas páginas abrem sem a moldura do Moodle. A barra leva de volta ao curso, à busca e à ajuda,
 * e a folha comum iguala barra, títulos, cores e alvos de toque à plataforma.
 */
function academia_barra(string $html): string {
    if (str_contains($html, 'class="academia-barra"')) {
        return $html;
    }
    $estilo = '<style>'
        . '.academia-barra{display:flex!important;flex-wrap:wrap;gap:.25rem;box-sizing:border-box;'
        . 'width:100%;margin:0 0 1.25rem!important;'
        . 'padding:.2rem .5rem!important;background:#0b2f3d;border-radius:.6rem}'
        // Nas páginas de largura total (com cabeçalho próprio), a barra acompanha a coluna do texto.
        . 'body:has(>header)>.academia-barra{width:calc(100% - 32px);max-width:788px;margin:.5rem auto 0!important}'
        . '.box h2{border-top:0;margin-top:.4em;padding-top:0}'
        . '.academia-barra a{display:inline-flex!important;align-items:center;min-height:44px;margin:0!important;'
        . 'padding:0 .8rem!important;color:#eef7f9!important;background:transparent!important;border:0!important;'
        . 'border-radius:.45rem!important;text-decoration:none!important;'
        . 'font:600 15px/1.2 system-ui,"Segoe UI",sans-serif!important}'
        . '.academia-barra a:hover{background:rgba(255,255,255,.12)!important}'
        . '.academia-barra a:focus-visible{outline:3px solid #f2b457!important;outline-offset:-3px}'
        . 'body h1,body h2,body h3{font-family:Charter,"Bitstream Charter",Cambria,Georgia,serif}'
        . 'body nav li a,#sumario+ol a{display:inline-flex;align-items:center;min-height:44px}'
        // As cores só valem no tema claro: a trilha integrativa tem tema escuro próprio.
        . '@media (prefers-color-scheme:light){:root{--acc:#0f5c74}body h1,body h2,body h3{color:#0b2f3d}'
        . 'body a{color:#0f5c74}}'
        . '</style>';
    $barra = '<div class="academia-barra" role="navigation" aria-label="Academia">';
    foreach (['AULAS-120' => 'Voltar ao curso', 'A120-TUTOR' => 'Dr.Psiqui', 'A120-AJUDA' => 'Ajuda'] as $alvo => $nome) {
        $barra .= '<a href="{{A120:' . $alvo . '}}">' . $nome . '</a>';
    }
    $barra .= '</div>';
    // A folha vai depois das folhas da própria página, para prevalecer.
    return preg_replace_callback('~<body(?![a-z])[^>]*>~i', fn(array $m) => $m[0] . $estilo . $barra, $html, 1);
}

\core\session\manager::set_user(get_admin());
$curso = $DB->get_record('course', ['idnumber' => 'AULAS-120'], '*', MUST_EXIST);
if (empty($CFG->forcelogin) || !empty($CFG->registerauth) || $DB->record_exists('enrol', [
    'courseid' => $curso->id, 'enrol' => 'guest', 'status' => ENROL_INSTANCE_ENABLED,
])) {
    cli_error('Confirme o controle de acesso do curso antes da publicacao.');
}

// 1. Lê e valida as pastas.
$erros = [];
foreach ($recursos as $idnumber => &$recurso) {
    $raiz = "$pasta/{$recurso['pasta']}";
    $recurso['arquivos'] = [];
    if (!is_file("$raiz/index.html")) {
        cli_error("Arquivo principal ausente: {$recurso['pasta']}/index.html");
    }
    $itens = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($raiz, FilesystemIterator::SKIP_DOTS));
    foreach ($itens as $item) {
        $nome = str_replace('\\', '/', substr($item->getPathname(), strlen($raiz) + 1));
        $extensao = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if ($item->isLink() || !preg_match('~^(?:[A-Za-z0-9_-][A-Za-z0-9._-]*/)*[A-Za-z0-9_-][A-Za-z0-9._-]*$~D', $nome)
                || !in_array($extensao, array_merge(ACADEMIA_TEXTO, ACADEMIA_BINARIO), true)) {
            $erros[] = "{$recurso['pasta']}/$nome: nome ou tipo de arquivo recusado";
            continue;
        }
        $conteudo = file_get_contents($item->getPathname());
        if ($conteudo === false || $conteudo === '') {
            $erros[] = "{$recurso['pasta']}/$nome: vazio ou ilegível";
            continue;
        }
        if ($extensao === 'html') {
            $conteudo = academia_marcar($conteudo);
            if ($recurso['pasta'] !== 'tutor') {
                $conteudo = academia_barra($conteudo);
            }
        }
        $recurso['arquivos'][$nome] = $conteudo;
    }
    ksort($recurso['arquivos']);
}
unset($recurso);

// 2. Confere marcas e links relativos antes de gravar qualquer coisa.
$externos = [];
$ausentes = [];
foreach ($recursos as $recurso) {
    foreach ($recurso['arquivos'] as $nome => $conteudo) {
        $extensao = strtolower(pathinfo($nome, PATHINFO_EXTENSION));
        if (!in_array($extensao, ACADEMIA_TEXTO, true)) {
            continue;
        }
        $onde = "{$recurso['pasta']}/$nome";
        preg_match_all(ACADEMIA_MARCA, $conteudo, $marcas, PREG_SET_ORDER);
        foreach ($marcas as $marca) {
            [, $alvo, $arquivo] = $marca;
            if (isset($recursos[$alvo])) {
                if ($arquivo !== '' && !isset($recursos[$alvo]['arquivos'][substr($arquivo, 1)])) {
                    $erros[] = "$onde: arquivo inexistente em $alvo$arquivo";
                }
            } else if ($arquivo !== '') {
                $erros[] = "$onde: caminho de arquivo só vale para os recursos deste script ($alvo)";
            } else if ($alvo !== 'AULAS-120') {
                $externos[$alvo] = true;
            }
        }
        if ($extensao !== 'html') {
            continue;
        }
        // Scripts embutidos ficam de fora: neles href/src é código, não marcação.
        $marcacao = preg_replace('~(<script\b[^>]*>).*?</script>~is', '$1</script>', $conteudo);
        preg_match_all('~\s(?:href|src|poster)\s*=\s*(["\'])(.*?)\1~is', $marcacao, $links);
        foreach ($links[2] as $link) {
            if ($link === '' || $link[0] === '#' || str_starts_with($link, '{{A120:')
                    || preg_match('~^(https?:|mailto:|data:image/)~i', $link)) {
                continue;
            }
            $local = rawurldecode(preg_split('~[?#]~', $link)[0]);
            $destino = ($link[0] === '/' || preg_match('~^[A-Za-z][A-Za-z0-9+.-]*:~', $link))
                ? null : academia_caminho($nome, $local);
            if ($destino === null || ($destino !== '' && !isset($recurso['arquivos'][$destino]))) {
                $erros[] = "$onde: link local que não funciona publicado: $link";
            }
        }
    }
}
$urls = ['AULAS-120' => (new moodle_url('/course/view.php', ['id' => $curso->id]))->out(false)];
$atividade = function (string $idnumber) use ($DB, $curso) {
    return $DB->get_record_sql('SELECT cm.id, cm.instance, m.name AS modname FROM {course_modules} cm
        JOIN {modules} m ON m.id = cm.module
        WHERE cm.course = ? AND cm.idnumber = ? AND cm.deletioninprogress = 0', [$curso->id, $idnumber]);
};
foreach (array_keys($externos) as $idnumber) {
    if ($cm = $atividade($idnumber)) {
        $urls[$idnumber] = (new moodle_url("/mod/{$cm->modname}/view.php", ['id' => $cm->id]))->out(false);
    } else if (in_array($idnumber, ACADEMIA_OPCIONAIS, true)) {
        $urls[$idnumber] = $urls['AULAS-120'];
        $ausentes[] = $idnumber;
    } else {
        $erros[] = "Atividade não encontrada no curso: $idnumber";
    }
}
foreach (array_keys($recursos) as $idnumber) {
    $cm = $atividade($idnumber);
    if ($cm && $cm->modname !== 'resource') {
        $erros[] = "$idnumber já existe e não é um recurso de arquivo";
    }
}
if ($erros) {
    cli_error("Publicação cancelada:\n - " . implode("\n - ", array_unique($erros)));
}
foreach ($ausentes as $idnumber) {
    mtrace("AVISO: $idnumber não existe; os links vão para a página do curso. Publique-a e rode de novo.");
}
if ($conferir) {
    mtrace('CONFERENCIA_OK ' . implode(' ', array_map(fn($r) => $r['pasta'] . '=' . count($r['arquivos']), $recursos)));
    exit(0);
}

$fs = get_file_storage();
$transacao = $DB->start_delegated_transaction();

// 3. Cria os recursos antes de gravar os arquivos, porque um aponta para o outro.
$criados = [];
foreach ($recursos as $idnumber => $recurso) {
    if (!$atividade($idnumber)) {
        $rascunho = file_get_unused_draft_itemid();
        $fs->create_file_from_string(['component' => 'user', 'filearea' => 'draft', 'itemid' => $rascunho,
            'filepath' => '/', 'filename' => 'index.html', 'contextid' => context_user::instance($USER->id)->id],
            $recurso['arquivos']['index.html']);
        academia_modulo($curso, $idnumber, ['modulename' => 'resource', 'section' => 0, 'name' => $recurso['nome'],
            'files' => $rascunho, 'display' => RESOURCELIB_DISPLAY_OPEN, 'showsize' => 0, 'showtype' => 0,
            'showdate' => 0, 'printintro' => 0, 'filterfiles' => 0]);
        $criados[$idnumber] = true;
    }
    $cm = $atividade($idnumber);
    $recursos[$idnumber]['cm'] = $cm;
    $urls[$idnumber] = (new moodle_url('/mod/resource/view.php', ['id' => $cm->id]))->out(false);
}

// 4. Troca as marcas e grava somente o que mudou.
$resolver = function (array $m) use (&$urls, $recursos) {
    $arquivo = $m[2] ?? '';
    if ($arquivo === '') {
        return $urls[$m[1]];
    }
    $relativo = substr($arquivo, 1);
    $diretorio = dirname($relativo) === '.' ? '/' : '/' . dirname($relativo) . '/';
    $contexto = context_module::instance($recursos[$m[1]]['cm']->id);
    // resource_pluginfile ignora o número de revisão, então a URL continua válida após atualizações.
    return moodle_url::make_pluginfile_url($contexto->id, 'mod_resource', 'content', 0, $diretorio,
        basename($relativo))->out(false);
};
$resultado = [];
foreach ($recursos as $idnumber => $recurso) {
    $contexto = context_module::instance($recurso['cm']->id);
    $finais = [];
    foreach ($recurso['arquivos'] as $nome => $conteudo) {
        if (in_array(strtolower(pathinfo($nome, PATHINFO_EXTENSION)), ACADEMIA_TEXTO, true)) {
            $conteudo = preg_replace_callback(ACADEMIA_MARCA, $resolver, $conteudo);
        }
        $finais['/' . $nome] = $conteudo;
    }
    $atuais = [];
    $principal = false;
    foreach ($fs->get_area_files($contexto->id, 'mod_resource', 'content', 0, 'id', false) as $arquivo) {
        $caminho = $arquivo->get_filepath() . $arquivo->get_filename();
        $atuais[$caminho] = $arquivo->get_contenthash();
        $principal = $principal || ($caminho === '/index.html' && (int)$arquivo->get_sortorder() === 1);
    }
    $desejados = array_map('sha1', $finais);
    ksort($atuais);
    ksort($desejados);
    $mudou = $atuais !== $desejados || !$principal;
    if ($mudou) {
        $fs->delete_area_files($contexto->id, 'mod_resource', 'content', 0);
        foreach ($finais as $caminho => $conteudo) {
            $diretorio = dirname($caminho);
            $fs->create_file_from_string(['contextid' => $contexto->id, 'component' => 'mod_resource',
                'filearea' => 'content', 'itemid' => 0,
                'filepath' => rtrim(str_replace('\\', '/', $diretorio), '/') . '/',
                'filename' => basename($caminho), 'sortorder' => $caminho === '/index.html' ? 1 : 0], $conteudo);
        }
        $DB->execute('UPDATE {resource} SET revision = revision + 1, timemodified = ? WHERE id = ?',
            [time(), $recurso['cm']->instance]);
    }
    $DB->set_field('resource', 'display', RESOURCELIB_DISPLAY_OPEN, ['id' => $recurso['cm']->instance]);
    $DB->set_field('resource', 'filterfiles', 0, ['id' => $recurso['cm']->instance]);

    // 5. Confere o que ficou gravado.
    $gravados = $fs->get_area_files($contexto->id, 'mod_resource', 'content', 0, 'sortorder DESC, id ASC', false);
    $primeiro = reset($gravados);
    if (count($gravados) !== count($finais) || !$primeiro
            || $primeiro->get_filepath() . $primeiro->get_filename() !== '/index.html') {
        throw new RuntimeException("Conferência falhou em $idnumber");
    }
    foreach ($gravados as $arquivo) {
        $caminho = $arquivo->get_filepath() . $arquivo->get_filename();
        if (($desejados[$caminho] ?? '') !== $arquivo->get_contenthash()) {
            throw new RuntimeException("Conteúdo divergente em $idnumber");
        }
    }
    $estado = isset($criados[$idnumber]) ? 'criado     ' : ($mudou ? 'atualizado ' : 'sem mudança');
    $resultado[] = "$estado $idnumber " . count($finais) . ' arquivo(s) ' . $urls[$idnumber];
}
$transacao->allow_commit();
rebuild_course_cache($curso->id, true);
foreach ($resultado as $linha) {
    mtrace($linha);
}
mtrace('COMPLEMENTOS_OK ' . count($resultado));
