<?php
// Посадочная «Доставка тортов по Баку — заказ из любой страны»: /tort-catdirilmasi/ (+ /az/, /en/).
// Тексты — ключи dlv_* в lang/{ru,az,en}.php (в админке «Страницы» → «Доставка»).
// Факты только с сайта и от владельца: часы доставки (delivery_d), минимум за 2 дня,
// фото торта перед доставкой, получатель не видит цену, доставка за пределы Баку —
// по договорённости в WhatsApp, неизвестный адрес уточняем звонком получателю.
// Об оплате, скидках и хранении не пишем.
$page = 'delivery';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/blog.php';   // blog_inline(): **жирный** и [ссылки](/путь/) в ответах

$page_title = seo_title('delivery', $t['dlv_title']);
$page_meta  = seo_desc('delivery', $t['dlv_meta']);
$page_schema = 'WebPage';
schema_breadcrumbs([[$t['nav_delivery'], '/tort-catdirilmasi/']]);

// Вопросы: dlv_fq1…/dlv_fa1…, пока такие ключи есть
$dlvFaq = [];
for ($i = 1; isset($t['dlv_fq' . $i], $t['dlv_fa' . $i]); $i++) {
    if (trim((string)$t['dlv_fq' . $i]) !== '' && trim((string)$t['dlv_fa' . $i]) !== '') $dlvFaq[] = [$t['dlv_fq' . $i], $t['dlv_fa' . $i]];
}
if ($dlvFaq) {
    schema_add([
        '@type'      => 'FAQPage',
        '@id'        => canonical_url() . '#faq',
        'mainEntity' => array_map(fn($qa) => [
            '@type'          => 'Question',
            'name'           => $qa[0],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => html_entity_decode(strip_tags(blog_inline($qa[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8')],
        ], $dlvFaq),
    ]);
}

// Торты для подарка: маме, любимым, другу, коллегам. Названия — нейтральные
// (без «на 8 марта»), поэтому product_card() получает контекст ''.
$dlvGifts = [
    'bento-tort-8-mart-sevimli-ana', 'bento-tort-8-mart-krem-guller', 'bento-tort-urek-2', 'bento-tort-8-mart-urek-love',
    'bento-tort-sen-hamidan-yaxsisan', 'bento-tort-sheep', 'bento-tort-mozaika', 'cake-to-go-flowers',
];
$gifts = [];
foreach ($dlvGifts as $gs) if (isset($PRODUCTS_BY_SLUG[$gs])) $gifts[] = $PRODUCTS_BY_SLUG[$gs];

// Праздники: ссылки на разделы, если они есть; 14 февраля без раздела — статья блога
$catOr = function (string $key, string $fallback): string {
    $c = categories()[$key] ?? null;
    return $c && ($c['page'] ?? '') === 'own' ? cat_url($c) : u($fallback);
};
$link14 = $catOr('14fevral', '/blog/sevgililer-gunu-tortu/');
$link8  = $catOr('8mart', '/bolme/bento-tort/');

// Кнопки WhatsApp на этой странице — с сообщением о доставке по Баку (dlv_wa_msg), чтобы
// сразу было видно, откуда заказ; нижняя кнопка сайта — с обычным сообщением
$dlvWa = 'https://wa.me/' . WA_NUMBER . '?text=' . rawurlencode((string)($t['dlv_wa_msg'] ?? $t['wa_msg']));

$waIco = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.5 15.3L2 22l4.9-1.4A10 10 0 1 0 12 2Zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .3-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.5.5c-.2.2-.3.4-.1.7.2.3.9 1.5 1.9 2.4 1.3 1.2 2.4 1.5 2.7 1.7.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2.1 1c.3.2.5.3.6.4.1.2.1.7-.2 1.2Z"/></svg>';

require __DIR__ . '/includes/header.php';
?>

<section class="page-hero dlv-hero">
  <div class="container">
    <div class="crumbs">
      <a href="<?= e(u('/')) ?>"><?= e($t['breadcrumb_home']) ?></a>
      <span class="sep">/</span>
      <span><?= e($t['nav_delivery']) ?></span>
    </div>
    <h1><?= e($t['dlv_h']) ?></h1>
    <p class="lead"><?= e($t['dlv_lead']) ?></p>
    <div class="hero-ctas dlv-ctas">
      <a class="btn btn-wa" href="<?= e($dlvWa) ?>" target="_blank" rel="noopener"><?= $waIco ?><?= e($t['btn_wa']) ?><span class="dlv-phone"> · <?= e(PHONE_DISPLAY) ?></span></a>
      <a class="btn btn-primary" href="<?= e(u('/bolme/bento-tort/')) ?>"><?= e($t['dlv_btn_catalog']) ?></a>
      <a class="btn btn-ghost" href="<?= e(u('/konstruktor/')) ?>"><?= e($t['dlv_btn_konstr']) ?></a>
    </div>
  </div>
</section>

<section class="catalog dlv">
  <div class="container">

    <div class="dlv-block reveal">
      <h2><?= e($t['dlv_steps_h']) ?></h2>
      <ol class="dlv-steps">
        <?php for ($i = 1; $i <= 3; $i++): ?>
        <li>
          <span class="num"><?= $i ?></span>
          <div><b><?= e($t['dlv_s' . $i . '_t']) ?></b><p><?= e($t['dlv_s' . $i . '_d']) ?></p></div>
        </li>
        <?php endfor; ?>
      </ol>
    </div>

    <div class="dlv-two">
      <div class="dlv-card reveal">
        <span class="ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></span>
        <h2><?= e($t['dlv_when_h']) ?></h2>
        <ul class="dlv-list">
          <li><?= e($t['delivery_d']) ?></li>
          <li><b><?= e($t['dlv_when_tz']) ?></b></li>
          <li><?= e($t['dlv_when_lead']) ?></li>
          <li><?= e($t['dlv_when_mon']) ?></li>
        </ul>
      </div>
      <div class="dlv-card reveal">
        <span class="ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg></span>
        <h2><?= e($t['dlv_rcp_h']) ?></h2>
        <ul class="dlv-list">
          <?php for ($i = 1; $i <= 4; $i++): ?><li><?= e($t['dlv_rcp_' . $i]) ?></li><?php endfor; ?>
        </ul>
      </div>
    </div>

    <?php if ($gifts): ?>
    <div class="dlv-block reveal">
      <h2><?= e($t['dlv_gifts_h']) ?></h2>
      <p class="dlv-sub"><?= e($t['dlv_gifts_d']) ?></p>
      <div class="pgrid">
        <?php foreach ($gifts as $p) product_card($p, true, null, ''); ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="dlv-msg reveal">
      <div>
        <h2><?= e($t['dlv_msg_h']) ?></h2>
        <p><?= e($t['dlv_msg_d']) ?></p>
      </div>
      <a class="btn btn-ghost" href="<?= e(u('/blog/tort-ucun-yazilar/')) ?>"><?= e($t['dlv_msg_link']) ?> →</a>
    </div>

    <div class="dlv-block reveal">
      <h2><?= e($t['dlv_dates_h']) ?></h2>
      <div class="dlv-two dlv-dates">
        <a class="dlv-date" href="<?= e($link14) ?>">
          <b><?= e($t['dlv_14_t']) ?></b>
          <p><?= e($t['dlv_14_d']) ?></p>
          <span><?= e($t['dlv_14_link']) ?> →</span>
        </a>
        <a class="dlv-date" href="<?= e($link8) ?>">
          <b><?= e($t['dlv_8_t']) ?></b>
          <p><?= e($t['dlv_8_d']) ?></p>
          <span><?= e($t['dlv_8_link']) ?> →</span>
        </a>
      </div>
    </div>

    <?php if ($dlvFaq): ?>
    <div class="dlv-block reveal" id="faq">
      <h2><?= e($t['cat_faq_h']) ?></h2>
      <div class="faq-list dlv-faq">
        <?php foreach ($dlvFaq as $qi => [$q, $a]): ?>
        <details<?= $qi === 0 ? ' open' : '' ?>>
          <summary><?= e($q) ?></summary>
          <div class="a"><?= blog_inline($a) ?></div>
        </details>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="more-card reveal">
      <div>
        <h3><?= e($t['dlv_cta_t']) ?></h3>
        <p><?= e($t['dlv_cta_d']) ?></p>
      </div>
      <div class="hero-ctas">
        <a class="btn btn-wa" href="<?= e($dlvWa) ?>" target="_blank" rel="noopener"><?= $waIco ?><?= e($t['btn_wa']) ?></a>
        <a class="btn btn-ghost" href="<?= e(u('/bolme/bento-tort/')) ?>"><?= e($t['dlv_btn_catalog']) ?></a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
