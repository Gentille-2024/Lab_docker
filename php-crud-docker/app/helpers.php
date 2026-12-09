<?php
declare(strict_types=1);

/** Global helper functions used by controllers and views. */

function config(string $key, mixed $default = null): mixed
{
    global $config;
    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Escape output for HTML (XSS protection). */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function url(string $path = '', array $query = []): string
{
    $url = '/' . ltrim($path, '/');
    $query = array_filter($query, fn($v) => $v !== '' && $v !== null);
    return $query ? $url . '?' . http_build_query($query) : $url;
}

/** URL of a file in /public with its last-change time, so browsers always load the newest version. */
function asset(string $path): string
{
    $file = APP_ROOT . '/public/' . ltrim($path, '/');
    return '/' . ltrim($path, '/') . '?v=' . (is_file($file) ? filemtime($file) : '1');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Render a view inside a layout. */
function view(string $name, array $data = [], string $layout = 'app'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . "/app/Views/{$name}.php";
    $content = ob_get_clean();
    require APP_ROOT . "/app/Views/layouts/{$layout}.php";
}

/* =========================================================
   Interface text (all labels live in app/Lang/en.php)
   ========================================================= */
function lang(): string
{
    return 'en';
}

function lang_lines(string $l): array
{
    static $cache = [];
    return $cache[$l] ??= require APP_ROOT . "/app/Lang/{$l}.php";
}

/** Translate a key, e.g. __('students.title') or __('flash.welcome', ['name' => 'Ana']). */
function __(string $key, array $replace = []): string
{
    $line = lang_lines(lang())[$key] ?? lang_lines('en')[$key] ?? $key;
    if (!is_string($line)) {
        return $key;
    }
    foreach ($replace as $k => $v) {
        $line = str_replace(':' . $k, (string)$v, $line);
    }
    return $line;
}

/** Translated list (month or day names). */
function __list(string $key): array
{
    return lang_lines(lang())[$key] ?? lang_lines('en')[$key];
}

function fmt_date(?string $value, bool $withTime = false): string
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);
    $months = __list('_months');
    $text = date('j', $ts) . ' ' . $months[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
    return $withTime ? $text . ', ' . date('H:i', $ts) : $text;
}

function today_label(): string
{
    return __list('_days')[(int)date('w')] . ', ' . fmt_date(date('Y-m-d'));
}

/* =========================================================
   QR verification links
   ========================================================= */

/** 20-character signed code: proves a link was made by this system and was not edited. */
function verify_token(array $student): string
{
    return substr(hash_hmac('sha256', 'student:' . $student['id'] . ':' . $student['reg_number'], config('key')), 0, 20);
}

/** Full verification URL, using the address the page was opened with. */
function verify_url(array $student): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . '/verify/' . $student['id'] . '/' . verify_token($student);
}

/* =========================================================
   Flash messages, old input, validation errors
   ========================================================= */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

function with_input(array $input, array $errors): void
{
    $_SESSION['_old'] = $input;
    $_SESSION['_errors'] = $errors;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

function error(string $key): ?string
{
    return $_SESSION['_errors'][$key] ?? null;
}

function clear_input(): void
{
    unset($_SESSION['_old'], $_SESSION['_errors']);
}

/** Error message HTML under a form field. */
function field_error(string $key): string
{
    return error($key) ? '<small class="field-error">' . e(error($key)) . '</small>' : '';
}

/* =========================================================
   CSRF protection
   ========================================================= */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['_csrf'] ?? '';
    return is_string($token) && hash_equals(csrf_token(), $token);
}

/* =========================================================
   Authentication
   ========================================================= */
function auth(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_auth(): void
{
    if (!auth()) {
        flash('warning', __('flash.login_required'));
        redirect('login');
    }
}

/* =========================================================
   Academic helpers
   ========================================================= */

/** e.g. "2026-2027" (a new academic year starts in September). */
function current_academic_year(): string
{
    $y = (int)date('Y');
    $start = (int)date('n') >= 9 ? $y : $y - 1;
    return $start . '-' . ($start + 1);
}

function academic_years(): array
{
    $start = (int)substr(current_academic_year(), 0, 4);
    $years = [];
    for ($y = $start; $y >= $start - 4; $y--) {
        $years[] = $y . '-' . ($y + 1);
    }
    return $years;
}

function grade_badge(float $mark): string
{
    [$letter] = App\Models\Mark::grade($mark);
    $class = ['A' => 'success', 'B' => 'info', 'C' => 'warning', 'F' => 'danger'][$letter];
    return '<span class="badge badge-' . $class . '">' . $letter . '</span>';
}

function fmt_mark(float|string|null $mark): string
{
    if ($mark === null || $mark === '') {
        return '—';
    }
    $m = (float)$mark;
    return floor($m) == $m ? (string)(int)$m : rtrim(rtrim(number_format($m, 2, '.', ''), '0'), '.');
}

/* =========================================================
   UI helpers
   ========================================================= */
function is_active(string $prefix): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($prefix === '/') {
        return $path === '/' ? 'active' : '';
    }
    return str_starts_with($path, $prefix) ? 'active' : '';
}

function initials(string $first, string $last = ''): string
{
    if ($last === '') {
        $parts = preg_split('/\s+/', trim($first));
        $first = $parts[0] ?? '';
        $last = count($parts) > 1 ? end($parts) : '';
    }
    return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1));
}

/** Photo if the student has one, otherwise coloured initials. */
function avatar(array $s, string $size = 'sm'): string
{
    $cls = 'avatar' . ($size ? " avatar-$size" : '');
    if (!empty($s['photo'])) {
        return '<img class="' . $cls . ' avatar-img" src="/uploads/students/' . e($s['photo']) . '" alt="" loading="lazy">';
    }
    $hue = crc32(($s['first_name'] ?? '') . ($s['last_name'] ?? '')) % 360;
    return '<span class="' . $cls . '" style="--hue:' . $hue . '">'
        . e(initials($s['first_name'] ?? '', $s['last_name'] ?? '')) . '</span>';
}

function status_badge(string $status): string
{
    $map = ['Active' => 'success', 'Suspended' => 'danger', 'Graduated' => 'info'];
    return '<span class="badge badge-' . ($map[$status] ?? 'muted') . '">' . e(__('status.' . $status)) . '</span>';
}

/** Build a sortable column header link. */
function sort_link(string $column, string $label, array $filters): string
{
    $current = $filters['sort'] ?? '';
    $dir = ($current === $column && ($filters['dir'] ?? '') === 'asc') ? 'desc' : 'asc';
    $arrow = $current === $column ? (($filters['dir'] ?? '') === 'asc' ? ' ▲' : ' ▼') : '';
    $query = array_merge($filters, ['sort' => $column, 'dir' => $dir, 'page' => null]);
    return '<a class="sort" href="' . e(url('students', $query)) . '">' . e($label) . $arrow . '</a>';
}
