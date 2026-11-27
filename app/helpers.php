<?php
function cfg(?string $k = null)
{
    static $c = null;
    if ($c === null) $c = require __DIR__ . '/../config.php';
    return $k === null ? $c : ($c[$k] ?? null);
}
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function now(): string { return date('Y-m-d H:i:s'); }

/** Folder the app is served from, so it works at / and at /schoolrun-ng on XAMPP. */
function base(): string
{
    static $b = null;
    if ($b === null) {
        $d = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $b = rtrim($d, '/');
    }
    return $b;
}
function url(string $path = ''): string { return base() . '/' . ltrim($path, '/'); }
function asset(string $path): string
{
    $f = __DIR__ . '/../assets/' . $path;
    return url('assets/' . $path) . '?v=' . (is_file($f) ? filemtime($f) : 1);
}
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode($data);
    exit;
}
function body(): array
{
    static $b = null;
    if ($b === null) {
        $raw = file_get_contents('php://input');
        $j = $raw ? json_decode($raw, true) : null;
        $b = is_array($j) ? $j : $_POST;
    }
    return $b;
}
function csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf() . '">'; }
function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF'] ?? (body()['_csrf'] ?? ''));
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) $t)) json_out(['error' => 'Your session expired. Reload the page and try again.'], 419);
}
function flash(?string $msg = null, string $kind = 'ok'): ?array
{
    if ($msg !== null) { $_SESSION['flash'] = ['msg' => $msg, 'kind' => $kind]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
function view(string $name, array $data = []): void
{
    extract($data);
    require __DIR__ . '/views/' . $name . '.php';
}
function first_name(string $full): string { return explode(' ', trim($full))[0]; }
function ago(string $dt): string
{
    $s = time() - strtotime($dt);
    if ($s < 45) return 'just now';
    if ($s < 3600) return floor($s / 60) . ' min ago';
    if ($s < 86400) return floor($s / 3600) . ' hr ago';
    return date('j M, H:i', strtotime($dt));
}
function icon(string $n): string
{
    static $p = [
        'bus' => '<path d="M5 4h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Z"/><path d="M3 11h18M7 17v2M17 17v2"/><circle cx="7.5" cy="14" r=".6"/><circle cx="16.5" cy="14" r=".6"/>',
        'map' => '<path d="m9 4-6 2v14l6-2 6 2 6-2V4l-6 2-6-2Z"/><path d="M9 4v14M15 6v14"/>',
        'users' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><circle cx="17.5" cy="9" r="2.3"/><path d="M17 14.2c2.3.3 4 2.3 4 4.8"/>',
        'child' => '<circle cx="12" cy="7" r="3.2"/><path d="M5.5 20a6.5 6.5 0 0 1 13 0"/>',
        'wheel' => '<circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="2"/><path d="M12 14v6.5M4 10.5l6 1M20 10.5l-6 1"/>',
        'route' => '<circle cx="6" cy="18" r="2.2"/><circle cx="18" cy="6" r="2.2"/><path d="M8.2 18H14a3 3 0 0 0 0-6h-4a3 3 0 0 1 0-6h5.8"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15L6 16Z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'chart' => '<path d="M4 20V4M4 20h16M8 16v-5M12 16V8M16 16v-3"/>',
        'home' => '<path d="M4 11 12 4l8 7v8a1 1 0 0 1-1 1h-4v-6h-6v6H5a1 1 0 0 1-1-1v-8Z"/>',
        'school' => '<path d="M3 10 12 5l9 5-9 5-9-5Z"/><path d="M7 12.5V17c1.5 1.3 3.2 2 5 2s3.5-.7 5-2v-4.500M21 10v5"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.500a11 11 0 0 0 5 5L15 13l5 2v4a1 1 0 0 1-1 1A15 15 0 0 1 4 5a1 1 0 0 1 1-1Z"/>',
        'alert' => '<path d="M12 4 2.5 20h19L12 4Z"/><path d="M12 10v4.500M12 17.300v.2"/>',
        'out' => '<path d="M14 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4M10 8l-4 4 4 4M6 12h9"/>',
        'pin' => '<path d="M12 21s-6.5-5.8-6.5-11a6.5 6.5 0 0 1 13 0C18.5 15.2 12 21 12 21Z"/><circle cx="12" cy="10" r="2.3"/>',
        'clock' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.500V12l3 2"/>',
        'shield' => '<path d="M12 3 5 6v5.500c0 4.3 2.9 7.7 7 9.5 4.1-1.8 7-5.2 7-9.500V6l-7-3Z"/><path d="m9 12 2.2 2.200L15 10.4"/>',
        'signal' => '<path d="M5 19v-3M10 19v-7M15 19V8M20 19V4"/>',
    ];
    $d = $p[$n] ?? '';
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/** Dotted outline map of Nigeria for the coverage section. Returns SVG circles and a lat/lng to x/y projector. */
function nigeria_map(array $schools): string
{
    // simplified border, clockwise from the Badagry coast: [lng, lat]
    $poly = [[2.7,6.4],[2.7,7.9],[2.8,9.1],[3.6,10.2],[3.6,11.7],[4.1,12.9],[4.1,13.5],[5.5,13.9],[6.9,13.0],[8.0,13.3],[9.6,12.8],[10.7,13.4],
             [12.5,13.1],[13.6,13.7],[14.2,12.4],[14.6,11.5],[13.8,11.0],[13.3,10.0],[12.9,9.4],[12.6,8.6],[12.0,7.7],[11.8,7.0],[11.3,6.6],
             [10.6,7.0],[10.1,6.9],[9.7,6.4],[8.9,5.8],[8.5,4.8],[8.3,4.5],[7.5,4.4],[7.0,4.4],[6.1,4.3],[5.4,5.2],[5.0,5.9],[4.4,6.3],[3.4,6.4]];
    $inside = function (float $x, float $y) use ($poly): bool {
        $in = false;
        for ($i = 0, $j = count($poly) - 1; $i < count($poly); $j = $i++) {
            [$xi, $yi] = $poly[$i]; [$xj, $yj] = $poly[$j];
            if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi)) $in = !$in;
        }
        return $in;
    };
    $px = fn(float $lng) => round(($lng - 2.3) * 50, 1);
    $py = fn(float $lat) => round((14.2 - $lat) * 50, 1);
    $svg = '<svg class="ngmap" viewBox="0 0 640 520" role="img" aria-label="Map of Nigeria with the six cities served"><g class="ngmap-dots">';
    for ($lat = 4.3; $lat <= 13.9; $lat += 0.3) {
        for ($lng = 2.6; $lng <= 14.7; $lng += 0.3) {
            if ($inside($lng, $lat)) $svg .= '<circle cx="' . $px($lng) . '" cy="' . $py($lat) . '" r="3.1"/>';
        }
    }
    $svg .= '</g>';
    foreach ($schools as $i => $s) {
        $x = $px((float) $s['Lng']); $y = $py((float) $s['Lat']);
        $left = $x > 430;
        $svg .= '<g class="ngmap-city" style="--d:' . ($i * 0.5) . 's"><circle class="ngmap-ping" cx="' . $x . '" cy="' . $y . '" r="9"/><circle class="ngmap-pin" cx="' . $x . '" cy="' . $y . '" r="6.5"/>'
              . '<text x="' . ($left ? $x - 14 : $x + 14) . '" y="' . ($y + 5) . '"' . ($left ? ' text-anchor="end"' : '') . '>' . e($s['City']) . '</text></g>';
    }
    return $svg . '</svg>';
}
function plate(string $no, string $extra = ''): string
{
    return '<span class="plate ' . $extra . '"><i aria-hidden="true"></i>' . e($no) . '</span>';
}
