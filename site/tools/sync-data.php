<?php
/**
 * Перенос данных из репозитория на сервер при деплое.
 *
 * Правило простое: всё, что правили в админке, остаётся серверным — такие
 * записи помечены полем edited. Остальное подтягивается из репозитория:
 * новые товары и категории добавляются, нетронутые — обновляются.
 * В правленых записях категорий и SEO новые поля из репозитория всё равно
 * добавляются (существующие не перезаписываются), а поля категорий, которых
 * в админке нет (items, faq, abroad, h1 — CAT_REPO_FIELDS), всегда берутся из репозитория.
 *
 * Запускается из .cpanel.yml:  php tools/sync-data.php /home/vanilla/public_html
 * Заказы, пользователи, расписание и настройки не трогаются никогда.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$src = __DIR__ . '/../data';
$dst = rtrim($argv[1] ?? '', '/') . '/data';
if (!is_dir($dst)) {
    fwrite(STDERR, "Нет папки $dst\n");
    exit(1);
}

function readJson(string $f): ?array
{
    if (!is_file($f)) return null;
    $d = json_decode((string)file_get_contents($f), true);
    return is_array($d) ? $d : null;
}

function writeJson(string $f, array $d): void
{
    // не записываем пустой файл, если кодирование не удалось
    $json = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false || $json === '') { echo "SKIP write $f: " . json_last_error_msg() . "
"; return; }
    $tmp = $f . '.tmp-sync';
    if (file_put_contents($tmp, $json, LOCK_EX) === strlen($json)) rename($tmp, $f); else @unlink($tmp);
}

function backup(string $f): void
{
    if (!is_file($f)) return;
    $dir = dirname($f) . '/backups';
    @mkdir($dir, 0775, true);
    @copy($f, $dir . '/' . basename($f, '.json') . '-' . date('Ymd-His') . '-deploy.json');
}

$log = [];

// ---------- каталог: добавляем товары, которых на сервере нет ----------
$a = readJson("$src/catalog.json");
$b = readJson("$dst/catalog.json");
if ($a && $b) {
    $byRepo = [];
    foreach ($a['products'] ?? [] as $p) $byRepo[$p['slug']] = $p;
    $add = $upd = 0;
    foreach ($b['products'] as &$p) {
        // товар правили в админке — оставляем как есть
        if (!empty($p['edited']) || !isset($byRepo[$p['slug']])) continue;
        if (json_encode($p) !== json_encode($byRepo[$p['slug']])) { $p = $byRepo[$p['slug']]; $upd++; }
    }
    unset($p);
    $have = array_flip(array_column($b['products'], 'slug'));
    $new  = array_values(array_filter($a['products'] ?? [], fn($p) => !isset($have[$p['slug']])));
    $add  = count($new);
    if ($add || $upd) {
        backup("$dst/catalog.json");
        if ($add) $b['products'] = array_merge($new, $b['products']);
        $b['updated'] = date('Y-m-d');
        writeJson("$dst/catalog.json", $b);
    }
    $log[] = "каталог: добавлено $add, обновлено $upd, всего " . count($b['products']);
} elseif ($a && !$b) {
    copy("$src/catalog.json", "$dst/catalog.json");
    $log[] = 'каталог: скопирован целиком (на сервере его не было)';
}

// ---------- категории: добавляем новые ключи ----------
// Поля раздела, которые правятся только в репозитории (в админке их нет): список тортов
// items, вопросы faq*, блок «из другой страны» abroad, заголовок страницы h1*
const CAT_REPO_FIELDS = ['items', 'faq', 'faq_ru', 'faq_az', 'faq_en', 'abroad', 'h1', 'h1_ru', 'h1_az', 'h1_en'];
$a = readJson("$src/categories.json");
$b = readJson("$dst/categories.json");
if ($a && $b) {
    $byRepo = [];
    foreach ($a['categories'] ?? [] as $c) $byRepo[$c['key']] = $c;
    $upd = 0;
    foreach ($b['categories'] as &$c) {
        if (!isset($byRepo[$c['key']])) continue;
        if (!empty($c['edited'])) {
            // правили в админке: свои поля не трогаем, но новые поля (например, cover) добавляем
            $before = json_encode($c);
            $c += array_diff_key($byRepo[$c['key']], $c);
            // поля, которых в админке нет, ведём только в репозитории: обновляем и убираем вслед за ним
            foreach (CAT_REPO_FIELDS as $rf) {
                if (array_key_exists($rf, $byRepo[$c['key']])) $c[$rf] = $byRepo[$c['key']][$rf];
                else unset($c[$rf]);
            }
            if (json_encode($c) !== $before) $upd++;
            continue;
        }
        if (json_encode($c) !== json_encode($byRepo[$c['key']])) { $c = $byRepo[$c['key']]; $upd++; }
    }
    unset($c);
    $have = array_flip(array_column($b['categories'], 'key'));
    $new  = array_values(array_filter($a['categories'] ?? [], fn($c) => !isset($have[$c['key']])));
    if ($new || $upd) {
        backup("$dst/categories.json");
        $b['categories'] = array_merge($b['categories'], $new);
        writeJson("$dst/categories.json", $b);
    }
    $log[] = 'категории: добавлено ' . count($new) . ", обновлено $upd";
} elseif ($a && !$b) {
    copy("$src/categories.json", "$dst/categories.json");
    $log[] = 'категории: скопированы целиком';
}

// ---------- SEO и тексты ----------
// Новые ключи добавляем. Существующие обновляем из репозитория, но только если
// их не правили в админке: при сохранении она ставит пометку edited. В правленом ключе
// добавляем только поля, которых на сервере нет (например, title_ru и desc_ru), — свои
// не трогаем. Поле SEO, очищенное в админке, хранится пустым (seo_row() в admin/index.php),
// поэтому деплой его не вернёт. В ключах, сохранённых в админке до декабря 2026, пустых
// полей RU/EN нет: туда деплой допишет RU/EN, если они есть в репозитории.
foreach (['seo.json', 'texts.json'] as $file) {
    $a = readJson("$src/$file");
    $b = readJson("$dst/$file");
    if (!$a) continue;
    if (!$b) { copy("$src/$file", "$dst/$file"); $log[] = "$file: скопирован целиком"; continue; }
    $added = $upd = 0;
    foreach ($a as $k => $v) {
        if (!array_key_exists($k, $b)) { $b[$k] = $v; $added++; continue; }
        if (is_array($b[$k]) && !empty($b[$k]['edited'])) {   // правил человек — его поля не трогаем
            if (is_array($v)) foreach ($v as $k2 => $v2) {
                if (!array_key_exists($k2, $b[$k])) { $b[$k][$k2] = $v2; $added++; }
            }
            continue;
        }
        if (is_array($v) && is_array($b[$k])) {
            foreach ($v as $k2 => $v2) {
                if (!array_key_exists($k2, $b[$k])) { $b[$k][$k2] = $v2; $added++; }
                elseif ($b[$k][$k2] !== $v2)        { $b[$k][$k2] = $v2; $upd++; }
            }
        } elseif ($b[$k] !== $v) { $b[$k] = $v; $upd++; }
    }
    if ($added || $upd) { backup("$dst/$file"); writeJson("$dst/$file", $b); }
    $log[] = "$file: добавлено ключей $added, обновлено $upd";
}

// ---------- витринные данные, которые ведём только в репозитории ----------
// bot-scenario.json — вопросы чат-бота: правятся в репозитории, на сервере — копия
foreach (['reviews.json', 'instagram.json', 'bot-scenario.json'] as $file) {
    if (is_file("$src/$file")) {
        copy("$src/$file", "$dst/$file");
        $log[] = "$file: обновлён";
    }
}

foreach ($log as $l) echo "  $l\n";
