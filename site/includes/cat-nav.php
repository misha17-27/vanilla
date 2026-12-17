<?php
// Навигация по категориям бенто-тортов — карточки с фото.
// $catNavActive — ключ текущего раздела: bento | bantik | sets | cat-{key}
$catNavImg = fn(string $type): string => cat_cover($type);   // обложка раздела или первый торт
// $catNavFilter — на странице «Бенто-торты» плитки фильтруют общую сетку.
// $catNavItems — карточки этой сетки: числа на плитках считаем по ним, каждый торт один раз
// (торт может стоять в нескольких разделах — через also или список items раздела)
$catNavFilter = $catNavFilter ?? false;
$catNavItems  = $catNavFilter ? ($catNavItems ?? null) : null;
// Раздел со своим списком items (праздничная подборка из тортов разных разделов, например
// «14 февраля») сетку не фильтрует: в общей сетке его торты подписаны по своим разделам
// («Бенто-торт на 8 марта …»), поэтому плитка ведёт на страницу раздела (data-link)
// и показывает число тортов на ней
$catNavLink   = fn(string $key): bool => $catNavFilter && !empty(categories()[$key]['items']);
$catNavCount  = function (string $key) use ($catNavItems, $catNavLink): int {
    if ($catNavItems === null || $catNavLink($key)) return count(products_of($key));
    return count(array_filter($catNavItems, fn($p) => in_array($key, product_cats($p), true)));
};
$catNav = [];
if ($catNavFilter) {
    $catNav['all'] = [u('/bolme/bento-tort/'), $t['cat_all'], '', 0, ''];
}
$catNav['bento'] = [u('/bolme/bento-tort/'), $t['nav_bento'], $catNavImg('bento'), $catNavCount('bento'), 'bento'];
foreach (own_categories() as $catNavC) {
    $catNav['cat-' . $catNavC['key']] = [cat_url($catNavC), cat_name($catNavC['key']), $catNavImg($catNavC['key']), $catNavCount((string)$catNavC['key']), $catNavC['key']];
}
if ($catNavFilter) {
    $catNav['all'][3] = $catNavItems !== null ? count($catNavItems) : array_sum(array_map(fn($r) => $r[3], $catNav));
    $catNav['all'][2] = $catNav['bento'][2];
}
// что показать на кнопке: текущий раздел.
// Переменные цикла — с приставкой catNav: файл подключается внутрь страниц (category.php
// и др.) и не должен затирать их $key, $c, $catKey
$catNavCur = $catNav[$catNavActive ?? ''] ?? reset($catNav);
?>
<div class="cat-picker" id="cat-picker">
  <button type="button" class="cat-picker-btn" id="cat-picker-btn" aria-expanded="false">
    <span>
      <b><?= e($catNavCur[1]) ?></b>
      <i><?= (int)$catNavCur[3] ?> <?= e($t['pcs']) ?></i>
    </span>
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
  </button>
<nav class="cat-nav<?= $catNavFilter ? ' is-filter' : '' ?>" aria-label="<?= e($t['nav_bento']) ?>">
  <?php foreach ($catNav as $catNavKey => [$catNavHref, $catNavLabel, $catNavPic, $catNavN, $catNavData]): if (!$catNavN) continue; ?>
  <a class="cat-tile <?= $catNavKey === ($catNavActive ?? '') ? 'on' : '' ?>" href="<?= e($catNavHref) ?>" <?= $catNavData !== '' && $catNavLink($catNavData) ? 'data-link' : 'data-cat="' . e($catNavData) . '"' ?>>
    <?php if ($catNavPic): ?><img loading="lazy" src="<?= e($catNavPic) ?>" alt="<?= e($catNavLabel) ?>" width="72" height="72"><?php endif; ?>
    <span>
      <b><?= e($catNavLabel) ?></b>
      <i><?= $catNavN ?> <?= e($t['pcs']) ?></i>
    </span>
  </a>
  <?php endforeach; ?>
</nav>
</div>
