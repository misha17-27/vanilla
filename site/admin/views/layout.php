<?php
$bare = !admin_logged();
$nav = [
    'Магазин' => [
        ['/admin/',          'dashboard', 'Обзор'],
        ['/admin/orders',    'orders',    'Заказы'],
        ['/admin/customers', 'customers', 'Клиенты'],
        ['/admin/schedule',  'schedule',  'Календарь'],
    ],
    'Контент' => [
        ['/admin/pages',      'pages',      'Страницы'],
        ['/admin/blog',       'blog',       'Блог'],
    ],
    'Каталог' => [
        ['/admin/products',   'products',   'Товары'],
        ['/admin/categories', 'categories', 'Категории'],
        ['/admin/reviews',    'reviews',    'Отзывы'],
        ['/admin/designs',    'designs',    'Дизайны клиентов'],
    ],
    'Настройки' => [
        ['/admin/seo',      'seo',      'SEO страниц'],
        ['/admin/settings', 'settings', 'Контакты и карта'],
        ['/admin/security', 'security', 'Безопасность'],
        ['/admin/users',    'users',    'Пользователи'],
        ['/admin/account',  'account',  'Мой профиль'],
    ],
];
$icons = [
    'security'  => '<path d="M12 3l7.5 3v5.2c0 4.6-3.1 8.3-7.5 9.8-4.4-1.5-7.5-5.2-7.5-9.8V6z"/><path d="M12 11v4"/><path d="M12 8.2h.01"/>',
    'users'     => '<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.2 2.7-5.2 6-5.2s6 2 6 5.2"/><path d="M17 7.5a3.2 3.2 0 0 1 0 6"/><path d="M18.5 15c1.9.6 3.5 2.2 3.5 5"/>',
    'schedule'  => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    'pages'     => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v4h4"/><path d="M9 12h6M9 16h6"/>',
    'blog'      => '<path d="M4 5h16M4 10h16M4 15h10M4 20h7"/><path d="M17 15l3 3-3 3"/>',
    'reviews'   => '<path d="M12 3.5l2.6 5.3 5.8.8-4.2 4.1 1 5.8L12 16.8l-5.2 2.7 1-5.8-4.2-4.1 5.8-.8z"/>',
    'orders'    => '<path d="M6 2h12l2 5H4z"/><path d="M5 7v13h14V7"/><path d="M9 11a3 3 0 0 0 6 0"/>',
    'customers' => '<circle cx="9" cy="8" r="3.4"/><path d="M3 20c0-3.3 2.7-5.4 6-5.4s6 2.1 6 5.4"/><path d="M16 5.2a3.4 3.4 0 0 1 0 6.6"/><path d="M17.5 14.9c2.1.6 3.5 2.3 3.5 5.1"/>',
    'categories'=> '<rect x="3" y="3" width="7.5" height="7.5" rx="1.6"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.6"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.6"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.6"/>',
    'seo'       => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
    'dashboard' => '<path d="M3 12l9-8 9 8"/><path d="M5 10v10h14V10"/>',
    'products'  => '<path d="M3 7l9-4 9 4-9 4z"/><path d="M3 7v10l9 4 9-4V7"/>',
    'designs'   => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="M21 16l-5-5-6 6"/>',
    'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1A1.7 1.7 0 0 0 9 19.4a1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1A1.7 1.7 0 0 0 4.6 9a1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    'account'   => '<path d="M12 3l7.5 3v5.2c0 4.6-3.1 8.3-7.5 9.8-4.4-1.5-7.5-5.2-7.5-9.8V6z"/><path d="M9 12l2 2 4-4"/>',
];
$here = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
$isOn = function (string $href) use ($here): bool {
    return $href === '/admin/' ? in_array($here, ['/admin/', '/admin'], true) : str_starts_with($here, $href);
};
// название открытого раздела — для кнопки меню на телефоне
$hereLabel = 'Меню';
foreach ($nav as $links) foreach ($links as [$href, , $label]) if ($isOn($href)) $hereLabel = $label;
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — Vanilla Cake</title>
<link rel="icon" href="/favicon.ico" sizes="32x32">
<link rel="stylesheet" href="/admin/assets/admin.css?v=17">
</head>
<body class="<?= $bare ? 'bare' : '' ?>">

<?php if ($bare): ?>
  <main class="auth">
    <?php require __DIR__ . '/login.php'; ?>
  </main>
<?php else: ?>
  <div class="shell">
    <aside class="side" id="side">
      <a class="brand" href="/admin/">
        <img src="/assets/logo.svg" alt="Vanilla Cake" width="130" height="30">
        <span>Admin</span>
      </a>
      <button type="button" class="side-toggle" id="side-toggle" aria-expanded="false" aria-controls="side-menu">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        <span><?= e($hereLabel) ?></span>
        <?php if ($newOrders && !$isOn('/admin/orders')): ?><i class="tally hot" title="Новые заказы"><?= $newOrders ?></i><?php endif; ?>
        <svg class="caret" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
      </button>
      <div class="side-menu" id="side-menu">
      <nav>
        <?php foreach ($nav as $group => $links): ?>
          <?php $visible = array_filter($links, fn($l) => can($l[1] === 'dashboard' ? 'dashboard' : $l[1])); ?>
          <?php if (!$visible) continue; ?>
          <div class="navgroup"><?= e($group) ?></div>
          <?php foreach ($links as [$href, $icon, $label]): if (!can($icon === 'dashboard' ? 'dashboard' : $icon)) continue; ?>
          <a href="<?= e($href) ?>" class="<?= $isOn($href) ? 'on' : '' ?>">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><?= $icons[$icon] ?></svg>
            <?= e($label) ?>
            <?php if ($icon === 'products'): ?><i class="tally"><?= count($products) ?></i><?php endif; ?>
            <?php if ($icon === 'orders' && $newOrders): ?><i class="tally hot"><?= $newOrders ?></i><?php endif; ?>
            <?php if ($icon === 'customers' && $customers): ?><i class="tally"><?= count($customers) ?></i><?php endif; ?>
            <?php if ($icon === 'categories'): ?><i class="tally"><?= count($cats) ?></i><?php endif; ?>
            <?php if ($icon === 'blog'): ?><i class="tally"><?= count(blog_all()) ?></i><?php endif; ?>
            <?php if ($icon === 'designs' && $designs): ?><i class="tally"><?= count($designs) ?></i><?php endif; ?>
            <?php if ($icon === 'users'): ?><i class="tally"><?= count($users) ?></i><?php endif; ?>
          </a>
          <?php endforeach; ?>
        <?php endforeach; ?>
      </nav>
      <div class="side-foot">
        <?php $meRow = me(); if ($meRow): ?>
        <div class="whoami">
          <small>Вы вошли как</small>
          <b><?= e($meRow['name']) ?></b>
          <i class="role <?= e($meRow['role']) ?>"><?= e(ROLES[$meRow['role']] ?? '') ?></i>
        </div>
        <?php endif; ?>
        <a href="/" target="_blank" rel="noopener">Открыть сайт ↗</a>
        <form method="post"><input type="hidden" name="action" value="logout"><button class="linkish">Выйти</button></form>
      </div>
      </div>
    </aside>

    <main class="main">
      <header class="top">
        <h1><?= e($title) ?></h1>
        <div class="top-acts">
          <a class="top-btn" href="/" target="_blank" rel="noopener">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>
            Сайт
          </a>
          <?php if ($view === 'products'): ?>
          <a class="top-btn accent" href="/admin/products?add=1">+ Добавить торт</a>
          <?php elseif ($view === 'categories'): ?>
          <a class="top-btn accent" href="/admin/categories?add=1">+ Добавить категорию</a>
          <?php elseif ($view === 'blog'): ?>
          <a class="top-btn accent" href="/admin/blog?add=1">+ Новая статья</a>
          <?php endif; ?>
          <form method="post" class="inline">
            <input type="hidden" name="action" value="logout">
            <button class="top-btn out">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 20H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h4"/><path d="M16 16l4-4-4-4"/><path d="M20 12H9"/></svg>
              Выйти
            </button>
          </form>
        </div>
      </header>

      <?php if ($note): ?><div class="flash <?= e($note['kind']) ?>"><?= e($note['message']) ?></div><?php endif; ?>

      <?php require __DIR__ . '/' . $view . '.php'; ?>
    </main>
  </div>
<?php endif; ?>

<script>
document.addEventListener('click', function (e) {
  var el = e.target.closest('[data-confirm]');
  if (el && !confirm(el.dataset.confirm)) e.preventDefault();
});
// Глазик в полях пароля: показывает и снова прячет введённый пароль
(function () {
  var EYE = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var EYE_OFF = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.6 6.6C3.8 8.4 2 12 2 12s3.6 7 10 7a9.8 9.8 0 0 0 5.4-1.6"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';
  document.querySelectorAll('input[type=password]:not(.in-cell)').forEach(function (inp) {
    var wrap = document.createElement('span');
    wrap.className = 'pw-wrap';
    inp.parentNode.insertBefore(wrap, inp);
    wrap.appendChild(inp);
    var b = document.createElement('button');
    b.type = 'button';
    b.className = 'pw-eye';
    function set(show) {
      inp.type = show ? 'text' : 'password';
      b.innerHTML = show ? EYE_OFF : EYE;
      b.setAttribute('aria-label', show ? 'Скрыть пароль' : 'Показать пароль');
      b.setAttribute('aria-pressed', show ? 'true' : 'false');
      b.title = b.getAttribute('aria-label');
    }
    set(false);
    b.addEventListener('click', function () {
      var pos = inp.selectionStart;
      set(inp.type === 'password');
      inp.focus();
      try { inp.setSelectionRange(pos, pos); } catch (e) {}
    });
    wrap.appendChild(b);
    // перед отправкой возвращаем обычное поле пароля, чтобы браузер предложил его сохранить
    if (inp.form) inp.form.addEventListener('submit', function () { set(false); });
  });
})();
// Меню разделов на телефоне: кнопка раскрывает список, Esc или нажатие мимо — сворачивают
(function () {
  var side = document.getElementById('side'), btn = document.getElementById('side-toggle');
  if (!side || !btn) return;
  function setOpen(on) {
    side.classList.toggle('open', on);
    btn.setAttribute('aria-expanded', on ? 'true' : 'false');
  }
  btn.addEventListener('click', function () { setOpen(!side.classList.contains('open')); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && side.classList.contains('open')) { setOpen(false); btn.focus(); }
  });
  document.addEventListener('click', function (e) {
    if (side.classList.contains('open') && !side.contains(e.target)) setOpen(false);
  });
})();
</script>
</body>
</html>
