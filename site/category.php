<?php
// Страница своей категории каталога: /bolme/{slug}/
// Категории заводятся в админке (data/categories.json), ключ приходит в $CAT_KEY.
// Необязательные поля записи раздела (правятся в data/categories.json):
//  items              — список адресов тортов, которые стоят в разделе первыми (products_of());
//  h1, h1_az, h1_en   — заголовок страницы, если он отличается от названия в меню (cat_h1());
//  faq, faq_az, faq_en — вопросы [{"q": …, "a": …}] с разметкой FAQPage (cat_faq());
//  abroad: true       — блок «Заказ из другой страны» со ссылкой на /tort-catdirilmasi/.
// В text и ответах FAQ работают **жирный** и ссылки [текст](/путь/) — как в блоге.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/blog.php';

$cat = categories()[$CAT_KEY ?? ''] ?? null;
if (!$cat) {
    http_response_code(404);
    $page = '404';
    $page_title = 'Vanilla Cake — 404';
    $page_meta  = $t['nf_text'];
    $page_robots = 'noindex, follow';
    require __DIR__ . '/includes/header.php';
    echo '<section class="page-hero"><div class="container"><h1>404</h1><p class="lead">' . e($t['nf_text']) . '</p></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$catKey = (string)$cat['key'];
$page  = 'cat-' . $catKey;
$items = products_of($catKey);
$name  = cat_name($catKey);
$h1    = cat_h1($catKey);
$desc  = trim((string)($cat['desc_' . $lang] ?? $cat['desc'] ?? ''));
$faq   = cat_faq($catKey);

if (SEO_LANG_TITLES) {
    $page_title = seo_title('cat_' . $catKey, seo_fit($t['seo_c_t'], $name));
    $page_meta  = seo_desc('cat_' . $catKey, seo_clip($desc !== '' ? $desc : $t['home_meta']));
} else {   // как на живом сайте до включения заголовков по языкам (config.php)
    $page_title = seo_title('cat_' . $catKey, $name . ' - Vanilla.az');
    $page_meta  = seo_desc('cat_' . $catKey, $desc !== '' ? $desc : $t['home_meta']);
}
if ($items) $og_image = CANON_HOST . asset($items[0]['img']);

$page_schema = 'CollectionPage';
schema_breadcrumbs([[$name, cat_url($cat)]]);
if ($items) schema_add(schema_item_list($items, $name, $catKey));
// Разметка вопросов — только для тех, что видны на странице
if ($faq) {
    schema_add([
        '@type'      => 'FAQPage',
        '@id'        => canonical_url() . '#faq',
        'mainEntity' => array_map(fn($qa) => [
            '@type'          => 'Question',
            'name'           => $qa[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => html_entity_decode(strip_tags(blog_inline($qa[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8')],
        ], $faq),
    ]);
}

// Праздничные разделы ссылаются друг на друга: со страницы 14 февраля — на 8 марта и наоборот
$catAlso = [];
foreach (['14fevral' => ['8mart'], '8mart' => ['14fevral']][$catKey] ?? [] as $ak) {
    $ac = categories()[$ak] ?? null;
    if ($ac && ($ac['page'] ?? '') === 'own' && products_of($ak)) $catAlso[] = $ac;
}

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <div class="crumbs">
      <a href="<?= e(u('/')) ?>"><?= e($t['breadcrumb_home']) ?></a>
      <span class="sep">/</span>
      <span><?= e($name) ?></span>
    </div>
    <h1><?= e($h1) ?></h1>
    <?php if ($desc !== ''): ?><p class="lead"><?= e($desc) ?></p><?php endif; ?>
  </div>
</section>

<section class="catalog">
  <div class="container">
    <div class="catalog-side">
      <aside class="catalog-filter">
        <?php $catNavActive = 'cat-' . $catKey; require __DIR__ . '/includes/cat-nav.php'; ?>
      </aside>
      <div class="catalog-main">
        <?php if ($items): ?>
        <div class="pgrid">
          <?php foreach ($items as $i => $p) product_card($p, $i > 3, null, $catKey); ?>
        </div>
        <?php else: ?>
        <p class="lead"><?= e($t['rev_empty']) ?></p>
        <?php endif; ?>
      </div>
    </div>

    <div class="sizes-wrap" style="margin-top:64px">
      <div class="size-card reveal">
        <h3><?= e($t['sizes_bento_h']) ?></h3>
        <p class="sub"><?= e($t['sizes_d']) ?></p>
        <div class="size-row"><span class="w"><?= e($t['size_b1_w']) ?></span><span class="p"><?= e($t['size_b1_p']) ?></span><span class="dots"></span><span class="c"><?= e($t['size_b1_c']) ?></span></div>
        <div class="size-row"><span class="w"><?= e($t['size_b2_w']) ?></span><span class="p"><?= e($t['size_b2_p']) ?></span><span class="dots"></span><span class="c"><?= e($t['size_b2_c']) ?></span></div>
        <div class="size-row"><span class="w"><?= e($t['size_b3_w']) ?></span><span class="p"><?= e($t['size_b3_p']) ?></span><span class="dots"></span><span class="c"><?= e($t['size_b3_c']) ?></span></div>
      </div>
      <div class="size-card reveal">
        <h3><?= e($t['fl_t']) ?></h3>
        <p class="sub"><?= e($t['fl_d']) ?></p>
        <div class="size-row"><span class="w"><?= e($t['fl1_t']) ?></span><span class="dots"></span><span class="c" style="color:var(--navy)"><?= e($t['fl1_s']) ?></span></div>
        <div class="size-row"><span class="w"><?= e($t['fl2_t']) ?></span><span class="dots"></span><span class="c" style="color:var(--navy)"><?= e($t['fl2_s']) ?></span></div>
        <div class="size-row"><span class="w"><?= e($t['fl3_t']) ?></span><span class="dots"></span><span class="c" style="color:var(--navy)"><?= e($t['fl3_s']) ?></span></div>
        <div class="size-note">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
          <span><a href="<?= e(u('/terkibler/')) ?>" style="color:var(--pink);font-weight:600"><?= e($t['nav_fillings']) ?> →</a></span>
        </div>
      </div>
    </div>

    <?php $catText = cat_text($catKey); if ($catText !== ''): ?>
    <div class="cat-text reveal">
      <h2><?= e($t['cat_text_h']) ?></h2>
      <?php foreach (preg_split('~\n\s*\n~u', $catText) as $para): $para = trim($para); if ($para === '') continue; ?>
      <p><?= blog_inline($para) ?></p>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($cat['abroad'])): ?>
    <div class="abroad-card reveal">
      <span class="abroad-ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 2.6 3.8 5.6 3.8 9s-1.3 6.4-3.8 9c-2.5-2.6-3.8-5.6-3.8-9S9.5 5.6 12 3Z"/></svg></span>
      <div>
        <h2><?= e($t['abroad_t']) ?></h2>
        <p><?= e($t['abroad_d']) ?></p>
      </div>
      <a class="btn btn-primary" href="<?= e(u('/tort-catdirilmasi/')) ?>"><?= e($t['abroad_btn']) ?></a>
    </div>
    <?php endif; ?>

    <?php if ($faq): ?>
    <div class="cat-faq reveal" id="faq">
      <h2><?= e($t['cat_faq_h']) ?></h2>
      <div class="faq-list">
        <?php foreach ($faq as $qi => [$q, $a]): ?>
        <details<?= $qi === 0 ? ' open' : '' ?>>
          <summary><?= e($q) ?></summary>
          <div class="a"><?= blog_inline($a) ?></div>
        </details>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($catAlso): ?>
    <div class="cat-also reveal">
      <h2><?= e($t['cat_also_h']) ?></h2>
      <div class="cat-also-row">
        <?php foreach ($catAlso as $ac): $acImg = cat_cover((string)$ac['key']); ?>
        <a class="cat-also-item" href="<?= e(cat_url($ac)) ?>">
          <?php if ($acImg): ?><img loading="lazy" src="<?= e(thumb_url($acImg)) ?>" alt="" width="72" height="72"><?php endif; ?>
          <span><?= e(cat_name((string)$ac['key'])) ?> →</span>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="more-card reveal">
      <div>
        <h3><?= e($t['bento_more_t']) ?></h3>
        <p><?= e($t['bento_more_d']) ?></p>
      </div>
      <a class="btn btn-primary" href="<?= IG_URL ?>" target="_blank" rel="noopener">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="2.5" y="2.5" width="19" height="19" rx="5.5"/><circle cx="12" cy="12" r="4.5"/><circle cx="17.6" cy="6.4" r="1.3" fill="currentColor" stroke="none"/></svg>
        Instagram
      </a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
