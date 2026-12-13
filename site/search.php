<?php
// Поиск по каталогу: /axtaris/?q=… (и /az/axtaris/, /en/axtaris/).
// С ?json=1 — первые 8 тортов для подсказок в шапке (assets/site.js).
// Страница служебная: noindex, в карте сайта её нет, canonical и hreflang не выводим.
// Как ищем — в includes/search.php.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/search.php';

$q = search_clean($_GET['q'] ?? '');
header('X-Robots-Tag: noindex, follow');

if (($_GET['json'] ?? '') === '1') {
    session_write_close();   // сессия подсказкам не нужна — не держим её, пока ищем
    $res = $q !== '' ? search_catalog($q) : ['items' => [], 'partial' => false];
    $items = [];
    foreach (array_slice($res['items'], 0, 8) as $p) {
        $items[] = [
            'name'  => product_name($p),
            'url'   => product_url($p),
            'img'   => thumb_url($p['img']),
            'price' => (string)($p['price'] ?? ''),
        ];
    }
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: private, max-age=300');
    echo json_encode([
        'q'     => $q,
        'total' => count($res['items']),
        'partial' => (bool)$res['partial'],   // точных совпадений нет — торты с частью слов
        'items' => $items,
        'url'   => u('/axtaris/') . ($q !== '' ? '?q=' . rawurlencode($q) : ''),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$res   = $q !== '' ? search_catalog($q) : ['items' => [], 'cats' => [], 'partial' => false];
$items = $res['items'];

$page        = 'search';
$qShort      = mb_strlen($q) > 60 ? rtrim(mb_substr($q, 0, 59)) . '…' : $q;
$page_title  = $q !== '' ? strtr($t['srch_title'], ['{q}' => $qShort]) : $t['srch_title_empty'];
$page_meta   = $t['srch_meta'];
$page_robots = 'noindex, follow';
$page_noalt  = true;                                      // без canonical и hreflang
$page_schema = 'SearchResultsPage';
$LANG_QS     = $q !== '' ? '?q=' . rawurlencode($q) : '';  // переключатель языка сохраняет запрос
$page_url    = canonical_url() . $LANG_QS;                // og:url и разметка — с запросом
require __DIR__ . '/includes/header.php';

// Плитка раздела — как в навигации каталога (includes/cat-nav.php)
$catTile = function (string $key) use ($t): void {
    $n = count(products_of($key));
    $img = cat_cover($key);
    echo '<a class="cat-tile" href="' . e(cat_link($key)) . '">'
       . ($img !== '' ? '<img loading="lazy" src="' . e($img) . '" alt="" width="72" height="72">' : '')
       . '<span><b>' . e(cat_name($key)) . '</b><i>' . $n . ' ' . e($t['pcs']) . '</i></span></a>';
};
// Разделы для пустой выдачи: все, где есть торты; в новогодний сезон новогодние — первыми
$popular = array_values(array_filter(array_map('strval', array_keys(categories())), fn($k) => (bool)products_of($k)));
if (ny_on('ny_slides') && in_array('yeniil', $popular, true)) {
    $popular = array_merge(['yeniil'], array_diff($popular, ['yeniil']));
}
?>

<section class="page-hero srch-hero">
  <div class="container">
    <div class="crumbs">
      <a href="<?= e(u('/')) ?>"><?= e($t['breadcrumb_home']) ?></a>
      <span class="sep">/</span>
      <span><?= e($t['srch_btn']) ?></span>
    </div>
    <h1><?= e($t['srch_h']) ?></h1>
    <form class="srch-form" action="<?= e(u('/axtaris/')) ?>" method="get" role="search">
      <svg class="srch-form-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="m20 20-4.3-4.3"/></svg>
      <input type="search" name="q" value="<?= e($q) ?>" maxlength="<?= SEARCH_MAXLEN ?>" placeholder="<?= e($t['srch_ph']) ?>" aria-label="<?= e($t['srch_lbl']) ?>" autocomplete="off" enterkeyhint="search"<?= $q === '' ? ' autofocus' : '' ?>>
      <button type="submit" class="btn btn-primary"><?= e($t['srch_submit']) ?></button>
    </form>
    <?php if ($q === ''): ?>
    <p class="lead"><?= e($t['srch_empty_d']) ?></p>
    <?php elseif ($items): ?>
    <p class="srch-count"><?= e(strtr($t['srch_count'], ['{q}' => $q, '{n}' => (string)count($items)])) ?></p>
    <?php endif; ?>
  </div>
</section>

<section class="catalog srch-res">
  <div class="container">
    <?php if ($items): ?>
      <?php if ($res['cats']): ?>
      <nav class="srch-cats" aria-label="<?= e($t['srch_cats']) ?>">
        <span class="srch-cats-h"><?= e($t['srch_cats']) ?></span>
        <div class="cat-nav"><?php foreach ($res['cats'] as $k) $catTile($k); ?></div>
      </nav>
      <?php endif; ?>
      <?php if ($res['partial']): ?><p class="srch-note"><?= e($t['srch_partial']) ?></p><?php endif; ?>
      <div class="pgrid">
        <?php foreach ($items as $i => $p) product_card($p, $i > 3); ?>
      </div>
    <?php else: ?>
      <div class="srch-empty">
        <?php if ($q !== ''): ?>
        <h2><?= e(strtr($t['srch_none_t'], ['{q}' => $q])) ?></h2>
        <p><?= e($t['srch_none_d']) ?></p>
        <?php else: ?>
        <h2><?= e($t['srch_popular']) ?></h2>
        <?php endif; ?>
        <div class="cat-nav"><?php foreach ($popular as $k) $catTile($k); ?></div>
      </div>
    <?php endif; ?>

    <div class="more-card reveal">
      <div>
        <h3><?= e($t['srch_own_t']) ?></h3>
        <p><?= e($t['srch_own_d']) ?></p>
      </div>
      <div class="srch-own-btns">
        <a class="btn btn-primary" href="<?= e(u('/konstruktor/')) ?>"><?= e($t['srch_konstr']) ?></a>
        <a class="btn btn-wa" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener">
          <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.5 15.3L2 22l4.9-1.4A10 10 0 1 0 12 2Zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .3-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.5.5c-.2.2-.3.4-.1.7.2.3.9 1.5 1.9 2.4 1.3 1.2 2.4 1.5 2.7 1.7.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2.1 1c.3.2.5.3.6.4.1.2.1.7-.2 1.2Z"/></svg>
          <?= e($t['btn_wa']) ?>
        </a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
