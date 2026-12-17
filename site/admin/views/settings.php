<div class="card">
  <div class="card-hd"><h2>Контакты</h2><span class="muted">видны на всех страницах сайта</span></div>
  <form method="post" class="pad">
    <input type="hidden" name="action" value="settings">
    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
    <div class="pair">
      <div>
        <label for="phone_display">Телефон (как показывать)</label>
        <input type="text" id="phone_display" name="phone_display" value="<?= e($SETTINGS['phone_display']) ?>">

        <label for="phone_tel">Телефон для звонка</label>
        <input type="text" id="phone_tel" name="phone_tel" value="<?= e($SETTINGS['phone_tel']) ?>">
        <p class="hint">Без пробелов, с кодом страны: +994552156343</p>

        <label for="wa_number">Номер WhatsApp</label>
        <input type="text" id="wa_number" name="wa_number" value="<?= e($SETTINGS['wa_number']) ?>">
        <p class="hint">Только цифры: 994552156343 — на него уходят все заказы</p>

        <label for="email">Email</label>
        <input type="text" id="email" name="email" value="<?= e($SETTINGS['email']) ?>">
      </div>
      <div>
        <label for="ig_url">Instagram — ссылка</label>
        <input type="text" id="ig_url" name="ig_url" value="<?= e($SETTINGS['ig_url']) ?>">

        <label for="ig_handle">Instagram — имя</label>
        <input type="text" id="ig_handle" name="ig_handle" value="<?= e($SETTINGS['ig_handle']) ?>">

        <label for="fb_url">Facebook</label>
        <input type="text" id="fb_url" name="fb_url" value="<?= e($SETTINGS['fb_url']) ?>">

        <label for="canon_host">Адрес сайта</label>
        <input type="text" id="canon_host" name="canon_host" value="<?= e($SETTINGS['canon_host']) ?>">
        <p class="hint">Меняйте, только если сайт переезжает на другой домен: от него зависят ссылки в заказах и данные для поисковиков.</p>
      </div>
    </div>

    <h3>Точка на карте</h3>
    <div class="pair">
      <div>
        <label for="map_lat">Широта</label>
        <input type="text" id="map_lat" name="map_lat" value="<?= e($SETTINGS['map_lat']) ?>">
        <label for="map_lng">Долгота</label>
        <input type="text" id="map_lng" name="map_lng" value="<?= e($SETTINGS['map_lng']) ?>">
        <p class="hint">Координаты кондитерской — по ним строится карта и маршруты на странице «Контакты».</p>
      </div>
      <div>
        <label for="map_url">Ссылка на Google Maps</label>
        <textarea id="map_url" name="map_url" rows="3"><?= e($SETTINGS['map_url']) ?></textarea>
        <p class="hint"><a href="<?= e($SETTINGS['map_url']) ?>" target="_blank" rel="noopener">Проверить ссылку ↗</a></p>
        <label for="map_short">Короткая ссылка на карту — для сообщений WhatsApp</label>
        <input type="text" id="map_short" name="map_short" value="<?= e($SETTINGS['map_short']) ?>" placeholder="https://maps.app.goo.gl/…">
        <p class="hint">Уходит в сообщение заказа при самовывозе и Bolt. В Google Maps: «Поделиться» → «Копировать ссылку». Пусто — отправляется длинная ссылка выше. <a href="<?= e(MAP_SHORT) ?>" target="_blank" rel="noopener">Проверить ↗</a></p>
      </div>
    </div>

    <h3>Отзывы в Google</h3>
    <div class="pair">
      <div>
        <label for="review_url">Ссылка для отзыва</label>
        <input type="text" id="review_url" name="review_url" value="<?= e($SETTINGS['review_url']) ?>" placeholder="https://g.page/r/…/review">
        <p class="hint">Откройте Google Бизнес-профиль → «Попросить оставить отзыв» и скопируйте ссылку. По ней сразу открывается окно отзыва. Пока поле пустое, кнопка «Оставить отзыв в Google» ведёт на вашу карточку на Google Картах.</p>
        <p class="hint"><a href="<?= e(REVIEW_URL) ?>" target="_blank" rel="noopener">Проверить, куда ведёт кнопка ↗</a></p>
      </div>
      <div>
        <label for="ga_id">Google Analytics (ID)</label>
        <input type="text" id="ga_id" name="ga_id" value="<?= e($SETTINGS['ga_id']) ?>" placeholder="G-XXXXXXXXXX">
        <p class="hint">Счётчик посещений. Пусто — счётчик на сайте отключён.</p>
      </div>
    </div>

    <h3>Сезоны</h3>
    <?php
    // Окна сезонов — SEASONS в includes/config.php (по времени Баку, каждый год)
    $mdTxt = function (string $md): string {
        static $mon = ['', 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня', 'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
        return (int)substr($md, 2) . ' ' . $mon[(int)substr($md, 0, 2)];
    };
    $seasonOpts = fn(string $key): array => [
        'auto' => 'Автоматически — с ' . $mdTxt(SEASONS[$key]['from']) . ' по ' . $mdTxt(SEASONS[$key]['to']),
        'on'   => 'Включено',
        'off'  => 'Выключено',
    ];
    $nyOpts = $seasonOpts('yeniil');
    $seasonNow = season_active();
    ?>
    <div class="pair">
      <div>
        <label for="ny_decor">Новогоднее оформление сайта</label>
        <select id="ny_decor" name="ny_decor">
          <?php foreach ($nyOpts as $v => $l): ?><option value="<?= $v ?>"<?= ($SETTINGS['ny_decor'] ?? 'auto') === $v ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <p class="hint">Гирлянда под шапкой, лёгкий снег и ссылка на новогодние торты в верхней строке. Сейчас: <b><?= ny_on('ny_decor') ? 'показывается' : 'не показывается' ?></b>.</p>
      </div>
      <div>
        <label for="ny_slides">Новогодние слайды на главной</label>
        <select id="ny_slides" name="ny_slides">
          <?php foreach ($nyOpts as $v => $l): ?><option value="<?= $v ?>"<?= ($SETTINGS['ny_slides'] ?? 'auto') === $v ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <p class="hint">Три слайда первыми, перед обычными, и новогодние и детские торты — первыми секциями главной. Тексты — в «Страницы» → «Главная». Сейчас: <b><?= ny_on('ny_slides') ? 'показываются' : 'не показываются' ?></b>.</p>
      </div>
    </div>
    <div class="pair">
      <?php foreach (['14fevral' => '14 февраля', '8mart' => '8 марта'] as $sk => $sl): $sSet = SEASONS[$sk]['setting']; $sCat = categories()[$sk] ?? null; ?>
      <div>
        <label for="<?= e($sSet) ?>">Сезон <?= e($sl) ?></label>
        <select id="<?= e($sSet) ?>" name="<?= e($sSet) ?>">
          <?php foreach ($seasonOpts($sk) as $v => $l): ?><option value="<?= $v ?>"<?= ($SETTINGS[$sSet] ?? 'auto') === $v ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <p class="hint">Раздел «<?= e($sCat['name'] ?? $sk) ?>» — первой секцией главной и ссылка на него в верхней строке сайта (и на телефоне).
          <?php if (!$sCat || ($sCat['page'] ?? '') !== 'own' || !products_of($sk)): ?>Сейчас: <b>раздела нет или в нём нет тортов — на сайте ничего не меняется</b>.
          <?php else: ?>Сейчас: <b><?= $seasonNow === $sk ? 'идёт' : (season_on($sk) ? 'включён, но первым показан другой сезон' : 'не идёт') ?></b>.<?php endif; ?></p>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="form-foot"><button>Сохранить</button></div>
  </form>
</div>

<?php $hsNames = home_sections(); $hsOrder = home_order(); $hsLast = count($hsOrder) - 1; ?>
<div class="card" id="home-order">
  <div class="card-hd"><h2>Главная: порядок секций</h2><span class="muted">слайдер, плитки разделов и преимущества всегда наверху</span></div>
  <div class="pad">
    <style>
      .ho-list{list-style:none;margin:0;padding:0;max-width:640px}
      .ho-list li{display:flex;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid #eef1f5}
      .ho-list .ho-n{width:24px;color:#8a97a6;font-variant-numeric:tabular-nums}
      .ho-list .ho-t{flex:1}
      .ho-list form{display:flex;gap:6px;margin:0}
      .ho-list button{min-width:38px;padding:6px 10px;line-height:1}
      .ho-list button[disabled]{opacity:.3;cursor:default}
    </style>
    <ol class="ho-list">
      <?php foreach ($hsOrder as $hi => $hk): ?>
      <li>
        <span class="ho-n"><?= $hi + 1 ?></span>
        <span class="ho-t"><?= e($hsNames[$hk] ?? $hk) ?><?php if (str_starts_with($hk, 'cat:') && !products_of(substr($hk, 4))): ?> <span class="muted">— в разделе нет тортов, на сайте не видна</span><?php endif; ?></span>
        <form method="post">
          <input type="hidden" name="action" value="home_order">
          <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
          <input type="hidden" name="key" value="<?= e($hk) ?>">
          <button name="dir" value="up" title="Выше" aria-label="Выше"<?= $hi === 0 ? ' disabled' : '' ?>>↑</button>
          <button name="dir" value="down" title="Ниже" aria-label="Ниже"<?= $hi === $hsLast ? ' disabled' : '' ?>>↓</button>
        </form>
      </li>
      <?php endforeach; ?>
    </ol>
    <form method="post" style="margin-top:14px">
      <input type="hidden" name="action" value="home_order">
      <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
      <button name="dir" value="reset" class="btn-ghost">Вернуть порядок по умолчанию</button>
    </form>
    <p class="hint">По умолчанию детские бенто-торты идут после «Бенто-тортов». Как только вы передвинете секцию, порядок фиксируется и больше сам не меняется.</p>
    <p class="hint">В сезон (настройки «Сезоны» выше) раздел праздника на сайте временно стоит первым — в новогодний сезон вместе с детскими тортами. Здесь он остаётся на своём месте: после праздника порядок на сайте возвращается сам.<?php if ($seasonNow !== null): ?> Сейчас первым показан раздел «<?= e(categories()[$seasonNow]['name'] ?? $seasonNow) ?>».<?php endif; ?></p>
  </div>
</div>
