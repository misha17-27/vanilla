<?php
require_once __DIR__ . '/includes/config.php';

$slug = $ROUTE_SLUG ?? '';
$prod = $PRODUCTS_BY_SLUG[$slug] ?? null;
if (!$prod) {
    http_response_code(404);
    $page = '404';
    $page_title = 'Vanilla Cake — 404';
    $page_meta  = $t['nf_text'];
    $page_robots = 'noindex, follow';
    require __DIR__ . '/includes/header.php';
    echo '<section class="page-hero"><div class="container"><h1>404</h1><p class="lead">' . e($t['nf_text']) . '</p>'
       . '<p style="margin-top:24px"><a class="btn btn-primary" href="' . e(u('/bolme/bento-tort/')) . '">' . e($t['nav_bento']) . '</a></p></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$name = product_name($prod);
$og_image   = str_starts_with($prod['img'], 'http') ? $prod['img'] : CANON_HOST . $prod['img'];
$og_type    = 'product';

// категория для крошек и раздела «похожие»
$catMap = [
    'bento' => [u('/bolme/bento-tort/'), $t['nav_bento'], 'bento'],
    'ctg'   => [u('/bolme/cake-to-go/'), $t['nav_ctg'],   'ctg'],
];
// у категории со своей страницей — свои крошки и свой пункт меню
$prodCat = categories()[$prod['type']] ?? null;
if ($prodCat && ($prodCat['page'] ?? '') === 'own') {
    $catMap[$prod['type']] = [cat_url($prodCat), cat_name($prod['type']), 'cat-' . $prod['type']];
} elseif (!isset($catMap[$prod['type']])) {
    $catMap[$prod['type']] = [u('/bolme/bento-tort/'), cat_name($prod['type']), 'bento'];
}
[$catUrl, $catLabel, $navSlug] = $catMap[$prod['type']];
$page = $navSlug;

// размеры и цены: по формату товара, если он задан, иначе по категории;
// у своих категорий без своего набора — бенто-размеры
$sizeOpts = $t['sizes_opt_' . ($prod['kind'] ?? $prod['type'])] ?? $t['sizes_opt_bento'];

// SEO на языке страницы: своё поле языка или общее, если оно на этом языке (seo_pick);
// иначе собираем из названия торта, его описания и цены
$minPrice = min(array_map(fn($o) => (float)$o[1], $sizeOpts));
$genDesc  = trim((string)($prod['desc_' . $lang] ?? ($lang === 'ru' ? ($prod['desc'] ?? '') : ''))) ?: $name . '.';
$genTail  = sprintf($t['seo_p_d'], '', rtrim(rtrim(number_format($minPrice, 2, '.', ''), '0'), '.'));
if (SEO_LANG_TITLES) {
    $page_title = seo_pick($prod, 'seo_title', seo_fit($t['seo_p_t'], $name));
    $page_meta  = seo_pick($prod, 'seo_desc', seo_clip($genDesc, 158 - mb_strlen($genTail)) . $genTail);
} else {   // как на живом сайте до включения заголовков по языкам (config.php)
    $page_title = seo_pick($prod, 'seo_title', $prod['title'] . ' - Vanilla.az');
    $page_meta  = seo_pick($prod, 'seo_desc', $t['home_meta']);
}

// Разметка товара: цена берётся из тех же размеров, что видит клиент
$page_schema = 'ItemPage';
schema_breadcrumbs([[$catLabel, $catUrl], [$name, product_url($prod)]]);
$prices = array_map(fn($o) => (float)$o[1], $sizeOpts);
$og_price = min($prices);
schema_add([
    '@type'       => 'Product',
    '@id'         => canonical_url() . '#product',
    'name'        => $name,
    'sku'         => $prod['slug'],
    'image'       => [$og_image],
    'description' => $page_meta,
    'category'    => $catLabel,
    'brand'       => ['@type' => 'Brand', 'name' => 'Vanilla Cake'],
    'url'         => CANON_HOST . product_url($prod),
    'offers'      => [
        '@type'         => 'AggregateOffer',
        'priceCurrency' => 'AZN',
        'lowPrice'      => min($prices),
        'highPrice'     => max($prices),
        'offerCount'    => count($sizeOpts),
        'availability'  => 'https://schema.org/PreOrder',
        'url'           => CANON_HOST . product_url($prod),
        'seller'        => ['@id' => CANON_HOST . '/#organization'],
        'offers'        => array_map(fn($o) => [
            '@type'         => 'Offer',
            'name'          => $o[0],
            'price'         => (float)$o[1],
            'priceCurrency' => 'AZN',
            'availability'  => 'https://schema.org/PreOrder',
            'url'           => CANON_HOST . product_url($prod),
        ], $sizeOpts),
    ],
]);

// похожие: тот же тип (и торты, кому этот тип добавлен в also), без текущего. Не через
// products_of(): список items праздничного раздела сюда не берём — ссылки «Похожие дизайны»
// на страницах товаров от него не меняются
$related = array_values(array_filter($PRODUCTS, fn($p) => $p['slug'] !== $slug
    && ($p['type'] === $prod['type'] || in_array($prod['type'], (array)($p['also'] ?? []), true))));
// порядок постоянный для каждого торта: одни и те же ссылки при каждом заходе поискового робота
usort($related, fn($a, $b) => crc32($slug . $a['slug']) <=> crc32($slug . $b['slug']));
$related = array_slice($related, 0, 4);

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero prod-hero">
  <div class="container">
    <div class="crumbs">
      <a href="<?= e(u('/')) ?>"><?= e($t['breadcrumb_home']) ?></a>
      <span class="sep">/</span>
      <a href="<?= e($catUrl) ?>"><?= e($catLabel) ?></a>
      <span class="sep">/</span>
      <span><?= e($name) ?></span>
    </div>
  </div>
</section>

<section class="prod-main">
  <div class="container">
    <div class="prod-layout">
      <div class="prod-ph reveal in">
        <img src="<?= e($prod['img']) ?>" alt="<?= e($name) ?>" width="600" height="600" fetchpriority="high">
      </div>
      <div class="prod-info">
        <h1><?= e($name) ?></h1>
        <div class="prod-price" id="prod-price"><?= e($sizeOpts[0][1]) ?> ₼</div>

        <div class="prod-opts">
          <div class="opt-row">
            <label for="opt-size"><?= e($t['opt_size']) ?></label>
            <select id="opt-size" autocomplete="off">
              <?php foreach ($sizeOpts as $i => $o): ?>
              <option value="<?= $i ?>"><?= e($o[0]) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="opt-row">
            <label><?= e($t['opt_sponge']) ?> · <?= e($t['opt_fill']) ?></label>
            <div class="duo">
              <select id="opt-sponge" autocomplete="off">
                <?php foreach ([1, 2, 3] as $i): ?>
                <option value="<?= $i ?>"><?= e($t["fl{$i}_t"]) ?></option>
                <?php endforeach; ?>
              </select>
              <select id="opt-fill" autocomplete="off">
                <?php foreach ($t['fl1_items'] as $item): ?>
                <option><?= e($item) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          <div class="opt-row">
            <label for="f-text"><?= e($t['f_text']) ?></label>
            <input class="txt" type="text" id="f-text" placeholder="<?= e($t['f_text_ph']) ?>" maxlength="80">
          </div>
        </div>

        <div class="up-box" id="up-box">
          <input type="file" id="up-input" accept="image/jpeg,image/png,image/webp" hidden>
          <button type="button" class="up-idle" id="up-idle">
            <span class="up-ico">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 8a2 2 0 0 1 2-2h2l1.5-2h7L17 6h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Z"/><circle cx="12" cy="13" r="3.6"/></svg>
            </span>
            <span class="up-txt">
              <b><?= e($t['up_t']) ?></b>
              <small><?= e($t['up_d']) ?></small>
              <small class="up-hint"><?= e($t['up_hint']) ?></small>
            </span>
          </button>
          <div class="up-load" id="up-load" hidden><span class="up-spin"></span><?= e($t['up_loading']) ?></div>
          <div class="up-done" id="up-done" hidden>
            <img id="up-thumb" alt="" width="56" height="56">
            <span class="up-txt"><b><?= e($t['up_ok']) ?></b><small><?= e($t['up_ok_d']) ?></small></span>
            <button type="button" class="up-remove" id="up-remove" aria-label="<?= e($t['up_remove']) ?>">×</button>
          </div>
          <div class="up-err" id="up-err" hidden></div>
        </div>

        <div class="prod-ctas">
          <button type="button" class="btn btn-primary" id="prod-order">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.5 15.3L2 22l4.9-1.4A10 10 0 1 0 12 2Zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .3-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.5.5c-.2.2-.3.4-.1.7.2.3.9 1.5 1.9 2.4 1.3 1.2 2.4 1.5 2.7 1.7.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2.1 1c.3.2.5.3.6.4.1.2.1.7-.2 1.2Z"/></svg>
            <?= e($t['pd_order']) ?>
          </button>
        </div>
        <div class="prod-note">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><rect x="3" y="5" width="18" height="17" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
          <span><?= e($t['pd_note']) ?></span>
        </div>
        <?php
        // Под заказом: как заказать из другой страны и праздничные разделы, в чьём списке
        // items стоит этот торт («Подходит к 14 февраля →», текст — lang-ключ pd_fits_{ключ})
        $prodFits = [];
        foreach (cat_items_index()[$prod['slug']] ?? [] as $fk) {
            $fc = categories()[$fk] ?? null;
            if ($fk === $prod['type'] || !isset($t['pd_fits_' . $fk]) || !$fc || ($fc['page'] ?? '') !== 'own') continue;
            $prodFits[] = [cat_url($fc), $t['pd_fits_' . $fk]];
        }
        ?>
        <p class="prod-links">
          <a href="<?= e(u('/tort-catdirilmasi/')) ?>"><?= e($t['pd_abroad']) ?> →</a>
          <?php foreach ($prodFits as [$fUrl, $fLbl]): ?><a href="<?= e($fUrl) ?>"><?= e($fLbl) ?> →</a><?php endforeach; ?>
        </p>
        <ul class="prod-perks">
          <li><?= e($t['u1t']) ?></li>
          <li><?= e($t['u2t']) ?></li>
          <li><?= e($t['u4d']) ?></li>
        </ul>
      </div>
    </div>

    <!-- Информация о товаре: вертикальные открытые секции -->
    <div class="pd-secs reveal">
      <section class="pd-sec">
        <h3><?= e($t['tab_desc']) ?></h3>
        <?php $own = trim((string)($prod['desc_' . $lang] ?? $prod['desc'] ?? '')); ?>
        <p><?= e($own !== '' ? $own : $t['pd_desc']) ?></p>
        <?php if ($own !== ''): ?><p><?= e($t['pd_desc']) ?></p><?php endif; ?>
        <ul class="tp-sizes">
          <?php foreach ($sizeOpts as $o): ?>
          <li><span><?= e($o[0]) ?></span><b><?= e($o[1]) ?> ₼</b></li>
          <?php endforeach; ?>
        </ul>
        <?php if (($prod['kind'] ?? $prod['type']) === 'ctg'): ?>
        <p class="tp-strong" style="margin-top:14px"><?= e($t['sizes_ctg_note']) ?></p>
        <?php endif; ?>
      </section>
      <section class="pd-sec">
        <h3><?= e($t['tab_fill']) ?></h3>
        <div class="tp-fill-grid">
          <?php foreach ([1, 2, 3] as $i): ?>
          <div class="tp-fill">
            <b><?= e($t["fl{$i}_t"]) ?> <?= e($t["fl{$i}_s"]) ?></b>
            <?php filling_rows($i); ?>
          </div>
          <?php endforeach; ?>
        </div>
        <p style="margin-top:20px"><?= e($t['fl_d']) ?> <a class="tp-link" href="<?= e(u('/terkibler/')) ?>"><?= e($t['nav_fillings']) ?> →</a></p>
      </section>
      <section class="pd-sec">
        <h3><?= e($t['tab_time']) ?></h3>
        <p><?= e($t['pd_time']) ?></p>
      </section>
      <section class="pd-sec">
        <h3><?= e($t['tab_del']) ?></h3>
        <p><?= e($t['pd_del']) ?></p>
      </section>
    </div>

    <?php if ($related): ?>
    <div class="sec-head" style="margin-top:76px">
      <span class="eyebrow">Vanilla</span>
      <h2><?= e($t['related_h']) ?></h2>
    </div>
    <div class="pgrid">
      <?php foreach ($related as $p) product_card($p, true, null, (string)$prod['type']); ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php
$modalName = $name;
$modalImg  = $prod['img'];
require __DIR__ . '/includes/order-modal.php';
?>

<script>
window.PROD_CFG = <?= json_encode([
    'intro'   => sprintf($t['wa_msg_p'], $name),
    'labels'  => [
        'size' => $t['opt_size'], 'sponge' => $t['opt_sponge'], 'fill' => $t['opt_fill'],
        'date' => $t['opt_date'], 'time' => $t['opt_time'], 'dl' => $t['opt_dl'], 'text' => $t['f_text'],
        'address' => $t['f_address'], 'name' => $t['f_name'], 'phone' => $t['f_phone'],
        'recipient' => $t['f_recipient'],
    ],
    'valFill'  => $t['val_fill'],
    'valDate'  => $t['val_date'],
    'mapSearching' => $t['map_searching'],
    'pointLbl' => $t['wa_point'],
    'pickupLbl' => $t['wa_pickup'],
    'boltLbl'   => $t['wa_bolt'],
    'pickupMap' => MAP_SHORT,   // самовывоз и Bolt: наш адрес на карте уходит в сообщение
    'valPhone' => $t['val_phone'],
    'locale'  => $lang,
    'sizes'   => $sizeOpts,
    'sponges' => [
        [$t['fl1_t'], $t['fl1_items']],
        [$t['fl2_t'], $t['fl2_items']],
        [$t['fl3_t'], $t['fl3_items']],
    ],
    'wa'      => 'https://wa.me/' . WA_NUMBER . '?text=',
    'purl'    => CANON_HOST . product_url($prod),
    'source'  => 'product',
    'orderName' => $name,
    'linkLbl' => $t['wa_link_lbl'],
    'upload'  => '/upload-design.php',
    'csrf'    => $_SESSION['csrf'],
    'closed'  => load_schedule()['closed'],
    'weekly'  => load_schedule()['weekly'],
    'special' => (object)load_schedule()['special'],   // особые часы: дата => [с, до]
    'design'  => $t['wa_design'],
    'errors'  => [
        'type'    => $t['up_e_type'],
        'size'    => $t['up_e_size'],
        'rate'    => $t['up_e_rate'],
        'generic' => $t['up_e_generic'],
    ],
], JSON_UNESCAPED_UNICODE) ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
