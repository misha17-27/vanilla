<?php
// Попап оформления заказа. Ожидает: $modalName (строка), $modalImg (путь или '').
require_once __DIR__ . '/g-review.php';
?>
<div class="modal-ov" id="order-modal" hidden>
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <button type="button" class="modal-x" id="modal-close" aria-label="Close">×</button>
    <div id="modal-form">
    <h3 class="modal-t" id="modal-title"><?= e($t['ord_t']) ?></h3>
    <div class="modal-sum">
      <?php if (!empty($modalImg)): ?>
      <img src="<?= e($modalImg) ?>" alt="" width="56" height="56">
      <?php endif; ?>
      <div><b><?= e($modalName) ?></b><span id="modal-sum-line"></span></div>
    </div>
    <div class="modal-body">
      <div class="opt-row">
        <label for="opt-dl"><?= e($t['opt_dl']) ?></label>
        <select id="opt-dl" autocomplete="off">
          <option value="courier"><?= e($t['dl_courier']) ?></option>
          <option value="bolt"><?= e($t['dl_bolt']) ?></option>
          <option value="pickup"><?= e($t['dl_pickup']) ?></option>
        </select>
      </div>
      <div class="bolt-note" id="bolt-note" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
        <span><?= e($t['dl_bolt_note']) ?> <a href="<?= MAP_URL ?>" target="_blank" rel="noopener"><?= e($t['dl_bolt_addr']) ?></a></span>
      </div>
      <div class="opt-row">
        <label><?= e($t['opt_date']) ?> <i class="req" title="<?= e($t['req_mark']) ?>">*</i> · <?= e($t['opt_time']) ?></label>
        <div class="f-field">
        <div class="duo">
          <div class="date-wrap">
            <button type="button" class="date-btn" id="opt-date">
              <span id="date-val"><?= e($t['date_ph']) ?></span>
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="17" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>
            </button>
            <div class="cal" id="cal" hidden>
              <div class="cal-head">
                <button type="button" id="cal-prev" aria-label="Prev">‹</button>
                <b id="cal-title"></b>
                <button type="button" id="cal-next" aria-label="Next">›</button>
              </div>
              <div class="cal-grid" id="cal-grid"></div>
              <div class="cal-note"><?= e($t['date_note']) ?></div>
            </div>
          </div>
          <select id="opt-time" autocomplete="off">
            <option value=""><?= e($t['time_ph']) ?></option>
          </select>
        </div>
        <p class="f-hint"><?= e($t['time_tz_note']) ?></p>
        </div>
      </div>
      <div class="bolt-note" id="mon-note" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
        <span><?= e($t['time_mon_note']) ?></span>
      </div>
      <?php // особые часы в этот день (SPECIAL_HOURS в config.php), {from} и {to} подставит site.js ?>
      <div class="bolt-note" id="day-note" data-tpl="<?= e($t['time_special_note']) ?>" hidden>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
        <span></span>
      </div>
      <div class="opt-row" id="row-address">
        <label for="f-address"><?= e($t['f_address']) ?> <i class="req" title="<?= e($t['req_mark']) ?>">*</i></label>
        <div class="addr-wrap">
          <input class="txt" type="text" id="f-address" placeholder="<?= e($t['f_address_ph']) ?>" maxlength="160" required>
          <button type="button" class="map-btn" id="map-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-5.3-7-11a7 7 0 0 1 14 0c0 5.7-7 11-7 11Z"/><circle cx="12" cy="10" r="2.6"/></svg>
            <?= e($t['map_btn']) ?>
          </button>
        </div>
      </div>
      <div class="opt-row">
        <label for="f-name"><?= e($t['f_name']) ?> <i class="req" title="<?= e($t['req_mark']) ?>">*</i></label>
        <input class="txt" type="text" id="f-name" placeholder="<?= e($t['f_name_ph']) ?>" maxlength="60" required>
      </div>
      <div class="opt-row">
        <label for="f-phone"><?= e($t['f_phone']) ?> <i class="req" title="<?= e($t['req_mark']) ?>">*</i></label>
        <div class="f-field">
          <input class="txt" type="tel" inputmode="tel" autocomplete="tel" id="f-phone" placeholder="<?= e($t['f_phone_ph']) ?>" maxlength="30" aria-describedby="f-phone-hint" required>
          <p class="f-hint" id="f-phone-hint"><?= e($t['f_phone_hint']) ?></p>
        </div>
      </div>
      <label class="chk">
        <input type="checkbox" id="f-other">
        <span><?= e($t['f_other']) ?></span>
      </label>
      <p class="f-hint" id="other-hint" hidden><?= e($t['f_other_hint']) ?> <a href="<?= e(u('/tort-catdirilmasi/')) ?>" target="_blank" rel="noopener"><?= e($t['f_other_link']) ?>&nbsp;→</a></p>
      <div class="opt-row" id="row-rname" hidden>
        <label for="f-rname"><?= e($t['f_recipient']) ?></label>
        <input class="txt" type="text" id="f-rname" placeholder="<?= e($t['f_rname_ph']) ?>" maxlength="60">
      </div>
      <div class="opt-row" id="row-rphone" hidden>
        <label for="f-rphone"><?= e($t['f_phone']) ?></label>
        <input class="txt" type="tel" inputmode="tel" autocomplete="tel" id="f-rphone" placeholder="<?= e($t['f_rphone_ph']) ?>" maxlength="30">
      </div>
    </div>
    <?php // капча Cloudflare: скрипт подгружает site.js при открытии окна, а не вместе со страницей ?>
    <?php if (turnstile_on()): ?><div class="ts-box" id="ts-box" data-sitekey="<?= e(load_security()['turnstile_site']) ?>"></div><?php endif; ?>
    <div class="modal-err" id="modal-err" hidden></div>
    <a class="btn btn-wa modal-send" id="modal-send" href="#" target="_blank" rel="noopener">
      <svg viewBox="0 0 24 24" fill="currentColor"><path d="M12 2a10 10 0 0 0-8.5 15.3L2 22l4.9-1.4A10 10 0 1 0 12 2Zm5.3 14.2c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .3-3.4-.7-2.9-1.2-4.7-4.1-4.9-4.3-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.5.5c-.2.2-.3.4-.1.7.2.3.9 1.5 1.9 2.4 1.3 1.2 2.4 1.5 2.7 1.7.3.1.5.1.7-.1l1-1.2c.2-.3.4-.2.7-.1l2.1 1c.3.2.5.3.6.4.1.2.1.7-.2 1.2Z"/></svg>
      <?= e($t['ord_send']) ?>
    </a>
    <p class="modal-note"><b><?= e($t['ord_confirm']) ?></b><?= e($t['pd_note']) ?></p>
    </div>
    <?php // после отправки: заказ ушёл в WhatsApp — благодарим и предлагаем отзыв ?>
    <div class="modal-done" id="modal-done" hidden>
      <div class="md-ok"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></div>
      <h3 class="modal-t"><?= e($t['done_t']) ?></h3>
      <p class="md-d"><?= e($t['done_d']) ?></p>
      <a class="md-again" id="modal-again" href="#" target="_blank" rel="noopener"><?= e($t['done_again']) ?></a>
      <div class="md-rev">
        <?= g_logo('md-g') ?>
        <div class="md-rev-txt"><b><?= e($t['done_rev_t']) ?></b><span><?= e($t['done_rev_d']) ?></span></div>
        <a class="btn btn-primary" href="<?= e(REVIEW_URL) ?>" target="_blank" rel="noopener"><?= e($t['rv_btn']) ?></a>
      </div>
    </div>
  </div>
</div>

<!-- Выбор точки доставки на карте -->
<div class="modal-ov map-ov" id="map-modal" hidden>
  <div class="map-win" role="dialog" aria-modal="true">
    <div class="map-head">
      <b><?= e($t['map_t']) ?></b>
      <button type="button" class="modal-x" id="map-close" aria-label="Close">×</button>
    </div>
    <div class="map-canvas" id="map-canvas"></div>
    <div class="map-foot">
      <div class="map-addr" id="map-addr"><?= e($t['map_hint']) ?></div>
      <div class="map-actions">
        <button type="button" class="btn btn-ghost" id="map-locate">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="7"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
          <?= e($t['map_locate']) ?>
        </button>
        <button type="button" class="btn btn-primary" id="map-apply"><?= e($t['map_apply']) ?></button>
      </div>
    </div>
  </div>
</div>
<?php // карта (Leaflet) подгружается при первом нажатии «Выбрать на карте» — см. site.js ?>
