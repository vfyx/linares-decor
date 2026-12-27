<?php
/**
 * Linares Decor — núcleo do site.
 * Armazena o conteúdo em arquivos JSON (pasta /data), sem precisar de banco de dados.
 */
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('DATA_DIR', ROOT . '/data');
define('UPLOAD_DIR', ROOT . '/uploads');
define('UPLOAD_URL', 'uploads');
define('MAX_UPLOAD_BYTES', 16 * 1024 * 1024);

date_default_timezone_set('America/Sao_Paulo');

require __DIR__ . '/logo.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

/* ---------- Dados ---------- */

function data_path(string $name): string
{
    // Salvo como .php com "exit" na 1ª linha: mesmo sem .htaccess (ex.: Nginx), o navegador nunca vê o conteúdo.
    return DATA_DIR . '/' . preg_replace('/[^a-z0-9_-]/i', '', $name) . '.json.php';
}

const DATA_GUARD = "<?php http_response_code(404); exit; ?>\n";

function load_data(string $name, $default = [])
{
    $file = data_path($name);
    if (!is_file($file)) {
        $seed = ROOT . '/includes/seed/' . preg_replace('/[^a-z0-9_-]/i', '', $name) . '.json';
        if (!is_file($seed)) return $default;
        $data = json_decode((string) file_get_contents($seed), true);
        if (!is_array($data)) return $default;
        save_data($name, $data);
        return $data;
    }
    $raw = (string) file_get_contents($file);
    if (str_starts_with($raw, DATA_GUARD)) $raw = substr($raw, strlen(DATA_GUARD));
    $json = json_decode($raw, true);
    return is_array($json) ? $json : $default;
}

function save_data(string $name, array $data): void
{
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0775, true);
    $file = data_path($name);
    $tmp = $file . '.tmp';
    file_put_contents($tmp, DATA_GUARD . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    rename($tmp, $file);
}

function settings(): array
{
    static $s = null;
    if ($s === null) $s = load_data('settings');
    return $s;
}

function setting(string $key, string $default = ''): string
{
    $s = settings();
    return isset($s[$key]) ? (string) $s[$key] : $default;
}

function new_id(): string
{
    return bin2hex(random_bytes(6));
}

/* ---------- Saída ---------- */

function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Texto com quebras de linha preservadas. */
function nl(?string $v): string
{
    return nl2br(e($v));
}

/** URL de imagem: aceita caminho local (uploads/...) ou URL externa. */
function img_url(?string $src): string
{
    $src = (string) $src;
    if ($src === '') return '';
    if (preg_match('#^https?://#i', $src)) return $src;
    return ltrim($src, '/');
}

/** Mesma URL, vista de dentro da pasta /admin. */
function admin_img(?string $src): string
{
    $u = img_url($src);
    return ($u === '' || preg_match('#^https?://#i', $u)) ? $u : '../' . $u;
}

function wa_number(): string
{
    return preg_replace('/\D/', '', setting('whatsapp', '5513997455425'));
}

function wa_link(string $message = ''): string
{
    $url = 'https://wa.me/' . wa_number();
    if ($message !== '') $url .= '?text=' . rawurlencode($message);
    return $url;
}

function categories(): array
{
    return [
        'cortinas'   => 'Cortinas',
        'persianas'  => 'Persianas',
        'toldos'     => 'Toldos',
        'manutencao' => 'Manutenção',
        'outros'     => 'Outros',
    ];
}

/* ---------- Segurança ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    // Envio maior que o limite do servidor: o PHP descarta tudo, inclusive o código de segurança.
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        http_response_code(413);
        exit('As fotos juntas passaram do limite do servidor. Volte e envie menos fotos por vez.');
    }
    $ok = isset($_POST['csrf']) && hash_equals(csrf_token(), (string) $_POST['csrf']);
    if (!$ok) {
        http_response_code(400);
        exit('Sessão expirada. Volte e tente novamente.');
    }
}

function admin_exists(): bool
{
    $a = load_data('admin');
    return !empty($a['user']) && !empty($a['hash']);
}

function is_logged_in(): bool
{
    return !empty($_SESSION['admin']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

/* ---------- Uploads ---------- */

/**
 * Normaliza $_FILES[campo] (único ou múltiplo) para uma lista.
 */
function files_list(string $field): array
{
    if (empty($_FILES[$field])) return [];
    $f = $_FILES[$field];
    if (!is_array($f['name'])) return [$f];
    $out = [];
    foreach ($f['name'] as $i => $name) {
        $out[] = [
            'name' => $name, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i],
            'error' => $f['error'][$i], 'size' => $f['size'][$i],
        ];
    }
    return $out;
}

/**
 * Salva uma imagem enviada. Retorna o caminho relativo (uploads/arquivo.jpg) ou null.
 */
function save_upload(array $file, array &$errors): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        $errors[] = '"' . $file['name'] . '" é maior do que o servidor aceita (' . ini_get('upload_max_filesize') . ').';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Falha ao enviar "' . $file['name'] . '" (código ' . $file['error'] . ').';
        return null;
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        $errors[] = '"' . $file['name'] . '" passa de 16 MB.';
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        $errors[] = '"' . $file['name'] . '" não é uma imagem JPG, PNG ou WEBP.';
        return null;
    }
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
    $ext = $types[$info[2]];
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $name;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        $errors[] = 'Não foi possível salvar "' . $file['name'] . '".';
        return null;
    }
    resize_image($dest, $info[2], 2000);
    return UPLOAD_URL . '/' . $name;
}

/**
 * Posição da câmera gravada na foto (1 = normal, 3 = de ponta-cabeça, 6 e 8 = deitada).
 * Lida direto do arquivo para não depender da extensão exif.
 */
function jpeg_orientation(string $path): int
{
    $d = (string) file_get_contents($path, false, null, 0, 131072);
    $p = strpos($d, "Exif\0\0");
    if ($p === false) return 1;
    $t = substr($d, $p + 6);
    $le = str_starts_with($t, 'II');
    $u16 = fn(int $o): int => $o >= 0 && strlen($t) >= $o + 2 ? unpack($le ? 'v' : 'n', $t, $o)[1] : 0;
    $u32 = fn(int $o): int => $o >= 0 && strlen($t) >= $o + 4 ? unpack($le ? 'V' : 'N', $t, $o)[1] : 0;
    $ifd = $u32(4);
    for ($i = 0, $n = min($u16($ifd), 200); $i < $n; $i++) {
        $o = $ifd + 2 + $i * 12;
        if ($u16($o) === 0x0112) return $u16($o + 8);
    }
    return 1;
}

/** Reduz imagens muito grandes (se a extensão GD estiver disponível). */
function resize_image(string $path, int $type, int $max): void
{
    if (!function_exists('imagecreatetruecolor')) return;
    [$w, $h] = getimagesize($path);
    if ($w <= $max && $h <= $max) return;
    @ini_set('memory_limit', '512M');
    if ($w * $h * 5 > 400 * 1024 * 1024) return; // grande demais para abrir na memória: mantém a original
    // Ao regravar, a foto perde a informação de posição; por isso ela é girada de verdade aqui.
    $turn = $type === IMAGETYPE_JPEG ? ([3 => 180, 6 => 270, 8 => 90][jpeg_orientation($path)] ?? 0) : 0;
    $ratio = min($max / $w, $max / $h);
    $nw = (int) round($w * $ratio);
    $nh = (int) round($h * $ratio);
    $src = match ($type) {
        IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
        IMAGETYPE_PNG  => @imagecreatefrompng($path),
        IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
        default => false,
    };
    if (!$src) return;
    $dst = imagecreatetruecolor($nw, $nh);
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    if ($turn) $dst = imagerotate($dst, $turn, 0);
    match ($type) {
        IMAGETYPE_JPEG => imagejpeg($dst, $path, 85),
        IMAGETYPE_PNG  => imagepng($dst, $path, 8),
        IMAGETYPE_WEBP => imagewebp($dst, $path, 85),
    };
}

/** Apaga um arquivo de upload local (ignora URLs externas e fotos usadas em outro lugar do site). */
function delete_upload(?string $src): void
{
    $src = (string) $src;
    if (!str_starts_with($src, UPLOAD_URL . '/')) return;
    // Chamada antes de salvar: 1 uso é o que está sendo removido; mais de 1 significa que outra parte ainda precisa dela.
    $uses = 0;
    foreach (['projects', 'services', 'settings'] as $name) {
        $data = load_data($name);
        array_walk_recursive($data, function ($v) use ($src, &$uses) { if ($v === $src) $uses++; });
    }
    if ($uses > 1) return;
    $path = UPLOAD_DIR . '/' . basename($src);
    if (is_file($path)) @unlink($path);
}
