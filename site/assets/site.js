// Mobile menu
var burger = document.getElementById('burger'), menu = document.getElementById('menu');
if (burger && menu) {
  function setMenu(open) {
    menu.classList.toggle('open', open);
    burger.classList.toggle('on', open);
    burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    document.documentElement.classList.toggle('menu-open', open);
  }
  var menuClose = document.getElementById('menu-close');
  if (menuClose) menuClose.addEventListener('click', function () { setMenu(false); });
  burger.addEventListener('click', function () {
    setMenu(!menu.classList.contains('open'));
  });
  var narrow = window.matchMedia('(max-width:1060px)');
  menu.addEventListener('click', function (e) {
    var link = e.target.closest('a');
    if (!link) return;
    // на телефоне нажатие на раздел с подменю раскрывает список, а не уводит со страницы
    var parent = link.parentNode;
    if (narrow.matches && parent && parent.classList.contains('has-sub') && link.parentNode === parent) {
      e.preventDefault();
      parent.classList.toggle('open');
      return;
    }
    setMenu(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && menu.classList.contains('open')) setMenu(false);
  });
}
// В поля телефона пускаем только цифры и знаки номера — буквы отсекаем сразу
(function () {
  var phones = document.querySelectorAll('input[type="tel"]');
  if (!phones.length) return;
  function clean(v) { return v.replace(/[^\d+()\-\s]/g, ''); }
  Array.prototype.forEach.call(phones, function (inp) {
    inp.addEventListener('input', function () {
      var v = clean(inp.value);
      if (v === inp.value) return;
      var pos = inp.selectionStart - (inp.value.length - v.length);
      inp.value = v;
      try { inp.setSelectionRange(pos, pos); } catch (e) {}
    });
    inp.addEventListener('paste', function (e) {
      var txt = (e.clipboardData || window.clipboardData).getData('text');
      if (clean(txt) === txt) return;
      e.preventDefault();
      inp.setRangeText(clean(txt), inp.selectionStart, inp.selectionEnd, 'end');
      inp.dispatchEvent(new Event('input', { bubbles: true }));
    });
  });
})();

// Кнопка «Категории» на телефоне: раскрывает список
(function () {
  var box = document.getElementById('cat-picker');
  var btn = document.getElementById('cat-picker-btn');
  if (!box || !btn) return;
  function open(v) {
    box.classList.toggle('open', v);
    btn.setAttribute('aria-expanded', v ? 'true' : 'false');
  }
  btn.addEventListener('click', function (e) { e.stopPropagation(); open(!box.classList.contains('open')); });
  document.addEventListener('click', function (e) { if (!box.contains(e.target)) open(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') open(false); });
  // выбрали категорию — закрываем и показываем её на кнопке
  box.addEventListener('click', function (e) {
    var tile = e.target.closest('.cat-tile');
    if (!tile) return;
    var b = tile.querySelector('b'), i = tile.querySelector('i');
    if (b) btn.querySelector('b').textContent = b.textContent;
    if (i) btn.querySelector('i').textContent = i.textContent;
    open(false);
  });
})();

// Фильтр каталога по категориям: плитки прячут лишние карточки без перезагрузки
(function () {
  var nav = document.querySelector('.cat-nav.is-filter');
  var grid = document.getElementById('cat-grid');
  if (!nav || !grid) return;
  var tiles = [].slice.call(nav.querySelectorAll('.cat-tile'));
  var cards = [].slice.call(grid.children);
  var empty = document.getElementById('cat-empty');

  function apply(cat, scroll) {
    var shown = 0;
    cards.forEach(function (c) {
      // data-cat — все разделы торта через пробел: торт может стоять в нескольких
      var ok = !cat || (' ' + (c.dataset.cat || '') + ' ').indexOf(' ' + cat + ' ') > -1;
      c.hidden = !ok;
      if (ok) shown++;
    });
    // плитка data-link (раздел-подборка) ведёт на свою страницу и в фильтре не участвует
    tiles.forEach(function (tl) { tl.classList.toggle('on', !tl.hasAttribute('data-link') && (tl.dataset.cat || '') === cat); });
    if (empty) empty.hidden = shown > 0;
    if (scroll) {
      var top = nav.getBoundingClientRect().top + window.pageYOffset - 90;
      window.scrollTo({ top: top, behavior: 'smooth' });
    }
  }

  nav.addEventListener('click', function (e) {
    var tile = e.target.closest('.cat-tile');
    if (!tile || tile.hasAttribute('data-link') || e.metaKey || e.ctrlKey || e.shiftKey || e.button) return;
    e.preventDefault();
    var cat = tile.dataset.cat || '';
    history.replaceState(null, '', cat ? '#' + cat : location.pathname);
    apply(cat, true);
  });

  // адрес с якорем открывает нужную категорию (в т.ч. старые #bantik и #sets)
  var hash = location.hash.replace('#', '');
  if (hash === 'sets') hash = 'set';
  if (hash && tiles.some(function (tl) { return tl.dataset.cat === hash; })) apply(hash, false);
})();

// Language dropdown: закрываем по клику мимо и по Esc
var langBoxes = [].slice.call(document.querySelectorAll('details.lang'));
if (langBoxes.length) {
  document.addEventListener('click', function (e) {
    langBoxes.forEach(function (b) { if (b.open && !b.contains(e.target)) b.open = false; });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') langBoxes.forEach(function (b) { b.open = false; });
  });
}

// Поиск в шапке: окно с подсказками по мере ввода. Без JS та же форма просто
// открывает страницу /axtaris/. Подсказки — /axtaris/?q=…&json=1 (search.php),
// запрос уходит только когда человек начал печатать.
(function () {
  var box = document.getElementById('nav-srch');
  if (!box || !window.fetch) return;
  var sum = box.querySelector('summary');
  var form = box.querySelector('form');
  var input = form && form.querySelector('input[name="q"]');
  var list = document.getElementById('nav-srch-list');
  var status = box.querySelector('.nav-srch-status');
  var all = box.querySelector('.nav-srch-all');
  var panel = box.querySelector('.nav-srch-panel');
  if (!sum || !input || !list || !status || !all || !panel) return;
  var T = form.dataset;
  // кэш без прототипа: запрос «constructor» или «toString» не должен найти метод объекта
  var opts = [], active = -1, timer = 0, seq = 0, ctrl = null, cache = Object.create(null);

  // поле — combobox, список — listbox (подсказки выбираются стрелками)
  input.setAttribute('role', 'combobox');
  input.setAttribute('aria-autocomplete', 'list');
  input.setAttribute('aria-controls', list.id);
  input.setAttribute('aria-expanded', 'false');

  function setOpen(v) {
    box.open = v;
    document.documentElement.classList.toggle('srch-open', v);
    if (v) {
      input.focus();   // в том же нажатии — иначе на iPhone не появится клавиатура
      fit();
      if (input.value.trim()) run(true);
    } else {
      clearTimeout(timer);
      highlight(-1);
    }
  }
  // Окно не длиннее видимой части экрана (с открытой клавиатурой — над ней): шапка
  // липкая, и то, что ниже края, иначе не прокрутить. Список внутри сжимается (style.css).
  var fitting = 0;
  function fit() {
    fitting = 0;
    if (!box.open) return;
    var vv = window.visualViewport;
    var bottom = vv ? vv.offsetTop + vv.height : window.innerHeight;
    panel.style.maxHeight = Math.max(150, Math.floor(bottom - panel.getBoundingClientRect().top - 12)) + 'px';
  }
  function fitLater() {
    if (box.open && !fitting) fitting = requestAnimationFrame(fit);
  }
  window.addEventListener('resize', fitLater);
  window.addEventListener('scroll', fitLater, { passive: true });
  if (window.visualViewport) {
    window.visualViewport.addEventListener('resize', fitLater);
    window.visualViewport.addEventListener('scroll', fitLater);
  }
  sum.addEventListener('click', function (e) {
    e.preventDefault();
    setOpen(!box.open);
  });
  document.addEventListener('click', function (e) {
    if (box.open && !box.contains(e.target)) setOpen(false);
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && box.open) {
      e.preventDefault();   // иначе браузер ещё и очистит поле type=search, а подсказки останутся
      setOpen(false);
      sum.focus();
    }
  });
  // фокус ушёл клавишей Tab за пределы окна — закрываем (щелчок по пустому месту окна
  // фокус никуда не переносит: relatedTarget пустой — окно остаётся)
  box.addEventListener('focusout', function (e) {
    if (box.open && e.relatedTarget && !box.contains(e.relatedTarget)) setOpen(false);
  });

  function fill(s, n) { return String(s || '').replace('{n}', n); }
  // Google Analytics видит поиск по ?q= только на странице результатов; переход сразу
  // на торт из подсказок отмечаем сами
  function track() {
    if (typeof window.gtag === 'function') {
      window.gtag('event', 'search', { search_term: input.value.trim(), transport_type: 'beacon' });
    }
  }
  // адреса из ответа — только свои, вида /…
  function local(u) { return typeof u === 'string' && /^\/(?![\/\\])/.test(u) ? u : ''; }

  function highlight(i) {
    if (opts[active]) {
      opts[active].classList.remove('on');
      opts[active].setAttribute('aria-selected', 'false');
    }
    active = opts[i] ? i : -1;
    if (active < 0) {
      input.removeAttribute('aria-activedescendant');
      return;
    }
    opts[active].classList.add('on');
    opts[active].setAttribute('aria-selected', 'true');
    input.setAttribute('aria-activedescendant', opts[active].id);
    if (opts[active].scrollIntoView) opts[active].scrollIntoView({ block: 'nearest' });
  }

  function reset() {
    list.textContent = '';
    opts = [];
    active = -1;
    list.hidden = true;
    all.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    input.removeAttribute('aria-activedescendant');
  }

  // Карточки собираем из элементов и textContent — данные в разметку не попадают
  function render(data) {
    reset();
    (data && data.items || []).forEach(function (it) {
      var url = local(it.url);
      if (!url) return;
      var a = document.createElement('a');
      a.href = url;
      a.id = 'nav-srch-o' + opts.length;
      a.tabIndex = -1;
      a.setAttribute('role', 'option');
      a.setAttribute('aria-selected', 'false');
      var src = local(it.img);
      if (src) {
        var img = document.createElement('img');
        img.src = src;
        img.alt = '';
        img.width = 48;
        img.height = 48;
        img.decoding = 'async';
        a.appendChild(img);
      }
      var sp = document.createElement('span');
      var b = document.createElement('b');
      b.textContent = String(it.name || '');
      var pr = document.createElement('i');
      pr.textContent = String(it.price || '');
      sp.appendChild(b);
      sp.appendChild(pr);
      a.appendChild(sp);
      list.appendChild(a);
      opts.push(a);
    });
    var total = data && +data.total || 0;
    list.hidden = !opts.length;
    input.setAttribute('aria-expanded', opts.length ? 'true' : 'false');
    status.textContent = !total ? fill(T.none, 0) : data.partial ? (T.partial || '') : fill(T.found, total);
    // ничего нет — та же ссылка ведёт на страницу результатов: там разделы, конструктор и WhatsApp
    var more = data && local(data.url);
    if (more) {
      all.href = more;
      all.textContent = (total ? fill(T.all, total) : (T.more || '')) + ' →';
      all.hidden = false;
    }
  }

  function run(now) {
    clearTimeout(timer);
    var q = input.value.replace(/\s+/g, ' ').trim();
    if (q.length < 2 && !/^\d$/.test(q)) {   // одной буквы мало, одна цифра — можно
      seq++;
      if (ctrl) ctrl.abort();
      reset();
      status.textContent = '';
      return;
    }
    if (cache[q]) {
      seq++;
      render(cache[q]);
      return;
    }
    timer = setTimeout(function () {
      var my = ++seq;
      if (ctrl) ctrl.abort();
      ctrl = window.AbortController ? new AbortController() : null;
      if (!opts.length) status.textContent = T.loading || '';
      fetch(form.action + '?q=' + encodeURIComponent(q) + '&json=1', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' },
        signal: ctrl ? ctrl.signal : undefined
      }).then(function (r) {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
      }).then(function (data) {
        cache[q] = data;
        if (my === seq) render(data);
      }).catch(function (err) {
        if (my === seq && !(err && err.name === 'AbortError')) status.textContent = '';
      });
    }, now ? 0 : 200);
  }

  input.addEventListener('input', function () { run(false); });
  // очистка поля, о которой браузер сообщает только событием search (крестик, Esc в Safari)
  input.addEventListener('search', function () { run(true); });
  input.addEventListener('keydown', function (e) {
    if (e.isComposing) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      if (!opts.length) {
        if (e.key === 'ArrowDown') run(true);
        return;
      }
      e.preventDefault();
      var i = active + (e.key === 'ArrowDown' ? 1 : -1);
      if (i >= opts.length) i = -1;          // после последней — обратно в поле
      else if (i < -1) i = opts.length - 1;
      highlight(i);
    } else if (e.key === 'Enter' && opts[active]) {
      e.preventDefault();                     // выбранная подсказка — сразу на торт
      track();
      location.href = opts[active].href;
    }                                          // иначе Enter отправляет форму: все результаты
  });
  list.addEventListener('click', function (e) {
    if (e.target.closest && e.target.closest('[role="option"]')) track();
  });
  list.addEventListener('mousemove', function (e) {
    var a = e.target.closest && e.target.closest('[role="option"]');
    if (a && opts.indexOf(a) !== active) highlight(opts.indexOf(a));
  });
})();

// Product configurator (size / sponge / filling -> price + WhatsApp message)
(function () {
  var cfg = window.PROD_CFG;
  if (!cfg) return;
  var sizeSel = document.getElementById('opt-size');
  var spongeSel = document.getElementById('opt-sponge');
  var fillSel = document.getElementById('opt-fill');
  var priceEl = document.getElementById('prod-price');
  var orderEl = document.getElementById('prod-order');
  var modal = document.getElementById('order-modal');
  var modalSend = document.getElementById('modal-send');
  var modalSum = document.getElementById('modal-sum-line');
  if (!sizeSel || !spongeSel || !fillSel || !priceEl || !orderEl || !modal) return;

  function refillFillings() {
    var items = cfg.sponges[spongeSel.selectedIndex][1];
    fillSel.innerHTML = items.map(function (i) {
      return '<option>' + i.replace(/&/g, '&amp;').replace(/</g, '&lt;') + '</option>';
    }).join('');
  }
  var designUrl = '';
  var design3dUrl = '';   // объёмный вид торта из конструктора
  var extraLines = [];
  var selDate = null;
  var pickedPoint = null; // выбранная на карте точка доставки
  window.__setDesign = function (u) { designUrl = u; update(); };
  window.__setDesign3d = function (u) { design3dUrl = u; update(); };
  window.__setExtras = function (arr) { extraLines = arr || []; update(); };
  var dlSel = document.getElementById('opt-dl');
  var timeSel = document.getElementById('opt-time');
  var monNote = document.getElementById('mon-note');
  var rowAddress = document.getElementById('row-address');
  var fAddress = document.getElementById('f-address');
  var fName = document.getElementById('f-name');
  var fPhone = document.getElementById('f-phone');
  var fOther = document.getElementById('f-other');
  var rowRname = document.getElementById('row-rname');
  var rowRphone = document.getElementById('row-rphone');
  var fRname = document.getElementById('f-rname');
  var fRphone = document.getElementById('f-rphone');
  var fText = document.getElementById('f-text');
  function pad2(n) { return (n < 10 ? '0' : '') + n; }
  function fmtDate(d) { return pad2(d.getDate()) + '.' + pad2(d.getMonth() + 1) + '.' + d.getFullYear(); }
  function isoDate(d) { return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()); }
  // Особые часы в отдельные дни (8 Марта и т.п.): {"2027-03-08": ["14:00", "19:00"]}.
  // Перекрывают правила дня недели и открывают день, если это не разовый выходной.
  var special = cfg.special || {};
  function specialOf(d) {
    var sp = d ? special[isoDate(d)] : null;
    return sp && sp.length === 2 ? sp : null;
  }
  var dayNote = document.getElementById('day-note');
  // Слоты времени: будни/по умолчанию 11:00–20:00, суббота — только 11:00–14:00
  function refreshSlots() {
    var wd = selDate ? selDate.getDay() : -1;
    var sp = specialOf(selDate);
    var lastStart  = wd === 6 ? 13 : 19;   // суббота — выдача до 14:00
    var firstStart = wd === 1 ? 17 : 11;   // понедельник — не раньше 17:00
    if (sp) {                               // особый день — свои часы
      firstStart = parseInt(sp[0], 10);
      lastStart = parseInt(sp[1], 10) - 1;
    }
    var cur = timeSel.value;
    var html = '<option value="">' + timeSel.options[0].textContent + '</option>';
    if (monNote) monNote.hidden = wd !== 1 || !!sp;
    if (dayNote) {
      dayNote.hidden = !sp;
      if (sp) dayNote.querySelector('span').textContent = (dayNote.getAttribute('data-tpl') || '')
        .replace('{date}', fmtDate(selDate)).replace('{from}', sp[0]).replace('{to}', sp[1]);
    }
    for (var h = firstStart; h <= lastStart; h++) {
      var v = h + ':00–' + (h + 1) + ':00';
      html += '<option' + (v === cur ? ' selected' : '') + '>' + v + '</option>';
    }
    timeSel.innerHTML = html;
  }
  var boltNote = document.getElementById('bolt-note');
  var otherHint = document.getElementById('other-hint');
  function toggleFields() {
    rowAddress.hidden = dlSel.value !== 'courier';
    if (boltNote) boltNote.hidden = dlSel.value !== 'bolt';
    var other = fOther.checked;
    rowRname.hidden = !other;
    rowRphone.hidden = !other;
    if (otherHint) otherHint.hidden = !other;   // ссылка «как заказать из другой страны»
  }
  function update() {
    var size = cfg.sizes[sizeSel.selectedIndex];
    priceEl.textContent = size[1] + ' ₼';
    var lines = [
      cfg.intro,
      cfg.labels.size + ': ' + size[0],
      cfg.labels.sponge + ': ' + cfg.sponges[spongeSel.selectedIndex][0],
      cfg.labels.fill + ': ' + fillSel.value
    ];
    var lettering = fText ? fText.value.replace(/[\u0000-\u001F\u007F]/g, ' ').trim() : '';
    if (lettering) lines.push(cfg.labels.text + ': ' + lettering);
    extraLines.forEach(function (l) { lines.push(l); });
    if (selDate) lines.push(cfg.labels.date + ': ' + fmtDate(selDate));
    if (timeSel.value) lines.push(cfg.labels.time + ': ' + timeSel.value);
    lines.push(cfg.labels.dl + ': ' + dlSel.options[dlSel.selectedIndex].textContent);
    // самовывоз и Bolt — сразу с нашим адресом на карте: клиенту не придётся его искать
    if (cfg.pickupMap && dlSel.value === 'pickup') lines.push(cfg.pickupLbl + ': ' + cfg.pickupMap);
    if (cfg.pickupMap && dlSel.value === 'bolt') lines.push(cfg.boltLbl + ': ' + cfg.pickupMap);
    if (dlSel.value === 'courier' && fAddress.value.trim()) lines.push(cfg.labels.address + ': ' + fAddress.value.trim());
    if (dlSel.value === 'courier' && pickedPoint) {
      lines.push(cfg.pointLbl + ': https://maps.google.com/?q=' + pickedPoint.lat + ',' + pickedPoint.lng);
    }
    if (fName.value.trim()) lines.push(cfg.labels.name + ': ' + fName.value.trim());
    if (fPhone.value.trim()) lines.push(cfg.labels.phone + ': ' + fPhone.value.trim());
    if (fOther.checked && (fRname.value.trim() || fRphone.value.trim())) {
      lines.push(cfg.labels.recipient + ': ' + [fRname.value.trim(), fRphone.value.trim()].filter(Boolean).join(', '));
    }
    lines.push(cfg.linkLbl + ': ' + cfg.purl);
    if (designUrl) lines.push(cfg.design + ': ' + designUrl);
    if (design3dUrl && cfg.design3d) lines.push(cfg.design3d + ': ' + design3dUrl);
    modalSend.href = cfg.wa + encodeURIComponent(lines.join('\n'));
    modalSum.textContent = size[0] + ' · ' + size[1] + ' ₼';
  }
  // Попап оформления заказа
  // после отправки окно показывает «Спасибо»; при новом открытии — снова форма
  var modalForm = document.getElementById('modal-form');
  var modalDone = document.getElementById('modal-done');
  var modalAgain = document.getElementById('modal-again');
  function showDone() {
    if (!modalForm || !modalDone) return;
    if (modalAgain) modalAgain.href = modalSend.href;   // если WhatsApp не открылся
    modalForm.hidden = true;
    modalDone.hidden = false;
    modal.querySelector('.modal').scrollTop = 0;
  }
  // Запоминаем дату торта: через день после неё попросим отзыв (см. ниже «Просьба об отзыве»)
  function rememberOrder() {
    if (!selDate || !window.vcRememberCake) return;
    window.vcRememberCake(selDate.getFullYear() + '-' + pad2(selDate.getMonth() + 1) + '-' + pad2(selDate.getDate()));
  }
  // Капча Cloudflare: грузим её скрипт при первом открытии окна, а не со страницей —
  // страница товара открывается быстрее. Поле cf-turnstile-response появится в #ts-box.
  var tsBox = document.getElementById('ts-box'), tsAsked = false, tsWidget = null;
  function loadTurnstile() {
    if (!tsBox || tsAsked) return;
    tsAsked = true;
    window.vcTsReady = function () {
      try { tsWidget = window.turnstile.render(tsBox, { sitekey: tsBox.getAttribute('data-sitekey'), size: 'flexible' }); } catch (e) { /* без капчи заказ всё равно уйдёт в WhatsApp */ }
    };
    if (window.turnstile) { window.vcTsReady(); return; }
    var s = document.createElement('script');
    s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=vcTsReady';
    s.async = true;
    document.head.appendChild(s);
  }
  function openModal() {
    loadTurnstile();
    if (modalForm && modalDone) { modalForm.hidden = false; modalDone.hidden = true; }
    modal.hidden = false;
    document.documentElement.classList.add('no-scroll');
  }
  function closeModal() {
    modal.hidden = true;
    document.documentElement.classList.remove('no-scroll');
  }
  // Проверка обязательных полей: дата, имя, телефон и адрес при доставке курьером
  var errBox = document.getElementById('modal-err');
  var fDate = document.getElementById('opt-date');
  function digits(s) { return (s.match(/\d/g) || []).length; }
  function validate() {
    var bad = [];
    if (fDate && !selDate) bad.push(fDate);   // дата — первой: в форме она выше остальных
    if (!fName.value.trim()) bad.push(fName);
    if (digits(fPhone.value) < 7) bad.push(fPhone);
    if (dlSel.value === 'courier' && !fAddress.value.trim()) bad.push(fAddress);
    [fDate, fName, fPhone, fAddress].forEach(function (inp) {
      if (inp) inp.classList.toggle('err', bad.indexOf(inp) > -1);
    });
    if (!bad.length) {
      if (errBox) errBox.hidden = true;
      return true;
    }
    if (errBox) {
      var one = bad.length === 1;
      var onlyPhone = one && bad[0] === fPhone && fPhone.value.trim();
      errBox.textContent = one && bad[0] === fDate ? (cfg.valDate || cfg.valFill) : onlyPhone ? cfg.valPhone : cfg.valFill;
      errBox.hidden = false;
    }
    bad[0].focus();
    // не выбрана дата — сразу открываем календарь. После текущего нажатия: иначе
    // его тут же закроет обработчик «нажали мимо календаря»
    if (bad[0] === fDate) setTimeout(function () { if (cal && cal.hidden) fDate.click(); }, 0);
    return false;
  }
  // Сохраняем заказ у себя, потом уже открываем WhatsApp
  function saveOrder() {
    var size = cfg.sizes[sizeSel.selectedIndex];
    var payload = {
      csrf: cfg.csrf,
      source: cfg.source || 'product',
      product: cfg.orderName || '',
      url: cfg.purl || '',
      size: size ? size[0] : '',
      price: size ? String(size[1]) + ' AZN' : '',
      sponge: cfg.sponges[spongeSel.selectedIndex] ? cfg.sponges[spongeSel.selectedIndex][0] : '',
      filling: fillSel.value,
      lettering: fText ? fText.value.trim() : '',
      date: selDate ? fmtDate(selDate) : '',
      time: timeSel.value,
      delivery: dlSel.options[dlSel.selectedIndex].textContent,
      address: dlSel.value === 'courier' ? fAddress.value.trim() : '',
      point: (dlSel.value === 'courier' && pickedPoint) ? (pickedPoint.lat + ',' + pickedPoint.lng) : '',
      name: fName.value.trim(),
      phone: fPhone.value.trim(),
      recipient: fOther.checked ? [fRname.value.trim(), fRphone.value.trim()].filter(Boolean).join(', ') : '',
      extras: extraLines.slice(),
      photos: [designUrl, design3dUrl].filter(Boolean)
    };
    if (window.__orderPhotos) payload.photos = payload.photos.concat(window.__orderPhotos());
    var cf = modal.querySelector('[name="cf-turnstile-response"]');
    if (cf) payload.captcha = cf.value;
    try {
      fetch('/order-save.php', {
        method: 'POST',
        body: JSON.stringify(payload),
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        keepalive: true
      });
    } catch (e) { /* заказ всё равно уходит в WhatsApp */ }
    // токен капчи одноразовый: для следующего заказа с этой же страницы — новый
    if (tsWidget !== null && window.turnstile) { try { window.turnstile.reset(tsWidget); } catch (e) { /* ничего */ } }
  }
  modalSend.addEventListener('click', function (e) {
    if (!validate()) { e.preventDefault(); return; }
    saveOrder();
    rememberOrder();
    // после перехода в WhatsApp: ссылка должна сработать до того, как кнопка скроется
    setTimeout(showDone, 0);
  });
  [fName, fPhone, fAddress].forEach(function (inp) {
    inp.addEventListener('input', function () {
      if (inp.classList.contains('err')) inp.classList.remove('err');
      if (errBox && !document.querySelector('.modal .err')) errBox.hidden = true;
    });
  });
  // ---- Выбор точки доставки на карте (Leaflet + OpenStreetMap) ----
  var mapModal = document.getElementById('map-modal');
  var mapBtn = document.getElementById('map-btn');
  var mapObj = null, mapMarker = null, mapPoint = null, geoTimer = null;
  // Leaflet (карта) — только когда клиент открыл выбор точки
  var leafletWait = false;
  function withLeaflet(fn) {
    if (window.L) { fn(); return; }
    if (leafletWait) return;
    leafletWait = true;
    var left = 2;                                   // ждём и стили, и скрипт
    function done() { if (--left === 0) { leafletWait = false; if (window.L) fn(); } }
    var css = document.createElement('link');
    css.rel = 'stylesheet';
    css.href = '/assets/vendor/leaflet/leaflet.css';
    css.onload = css.onerror = done;
    document.head.appendChild(css);
    var js = document.createElement('script');
    js.src = '/assets/vendor/leaflet/leaflet.js';
    js.onload = js.onerror = done;
    document.head.appendChild(js);
  }
  function openMap() {
    if (!window.L) { withLeaflet(openMap); return; }
    mapModal.hidden = false;
    var start = pickedPoint || { lat: 40.4093, lng: 49.8671 }; // Баку
    if (!mapObj) {
      mapObj = L.map('map-canvas', { zoomControl: true }).setView([start.lat, start.lng], pickedPoint ? 17 : 12);
      L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
      }).addTo(mapObj);
      mapMarker = L.marker([start.lat, start.lng], { draggable: true }).addTo(mapObj);
      mapMarker.on('dragend', function () { setPoint(mapMarker.getLatLng()); });
      mapObj.on('click', function (e) { mapMarker.setLatLng(e.latlng); setPoint(e.latlng); });
    } else {
      mapObj.setView([start.lat, start.lng], pickedPoint ? 17 : 12);
      mapMarker.setLatLng([start.lat, start.lng]);
    }
    setTimeout(function () { mapObj.invalidateSize(); }, 60);
  }
  function closeMap() { mapModal.hidden = true; }
  // координаты -> адрес (Nominatim), с задержкой чтобы не спамить
  function setPoint(latlng) {
    mapPoint = { lat: +latlng.lat.toFixed(6), lng: +latlng.lng.toFixed(6) };
    var box = document.getElementById('map-addr');
    box.textContent = cfg.mapSearching;
    if (geoTimer) clearTimeout(geoTimer);
    geoTimer = setTimeout(function () {
      fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=' + cfg.locale +
            '&lat=' + mapPoint.lat + '&lon=' + mapPoint.lng)
        .then(function (r) { return r.json(); })
        .then(function (d) {
          var a = d && d.address ? d.address : null;
          var parts = a ? [a.road, a.house_number, a.suburb || a.neighbourhood, a.city || a.town || a.village].filter(Boolean) : [];
          mapPoint.text = parts.length ? parts.join(', ') : (d && d.display_name ? d.display_name : '');
          box.textContent = mapPoint.text || (mapPoint.lat + ', ' + mapPoint.lng);
        })
        .catch(function () { box.textContent = mapPoint.lat + ', ' + mapPoint.lng; });
    }, 400);
  }
  if (mapBtn) {
    mapBtn.addEventListener('click', openMap);
    document.getElementById('map-close').addEventListener('click', closeMap);
    mapModal.addEventListener('click', function (e) { if (e.target === mapModal) closeMap(); });
    document.getElementById('map-locate').addEventListener('click', function () {
      if (!navigator.geolocation || !mapObj) return;
      navigator.geolocation.getCurrentPosition(function (pos) {
        var ll = { lat: pos.coords.latitude, lng: pos.coords.longitude };
        mapObj.setView([ll.lat, ll.lng], 17);
        mapMarker.setLatLng([ll.lat, ll.lng]);
        setPoint(ll);
      });
    });
    document.getElementById('map-apply').addEventListener('click', function () {
      if (mapPoint) {
        pickedPoint = mapPoint;
        if (mapPoint.text && !fAddress.value.trim()) fAddress.value = mapPoint.text;
        fAddress.classList.remove('err');
        update();
      }
      closeMap();
    });
  }
  window.__mapPoint = function () { return pickedPoint; };

  orderEl.addEventListener('click', function () { update(); openModal(); });
  document.getElementById('modal-close').addEventListener('click', closeModal);
  modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) closeModal(); });
  sizeSel.addEventListener('change', update);
  spongeSel.addEventListener('change', function () { refillFillings(); update(); });
  fillSel.addEventListener('change', update);
  dlSel.addEventListener('change', function () { toggleFields(); update(); });
  timeSel.addEventListener('change', update);
  fOther.addEventListener('change', function () { toggleFields(); update(); });
  [fAddress, fName, fPhone, fRname, fRphone, fText].forEach(function (inp) {
    if (inp) inp.addEventListener('input', update);
  });
  refreshSlots();
  toggleFields();
  update();

  // Календарь желаемой даты. Выходные приходят из админки: постоянные дни недели
  // и разовые даты — их клиент выбрать не может. День с особыми часами открыт,
  // если его не закрыли разовым выходным (те же правила — day_closed() в config.php).
  var offWeekly = cfg.weekly || [0];
  var offDates  = cfg.closed || [];
  function isClosed(dt) {
    if (offDates.indexOf(isoDate(dt)) > -1) return true;
    if (specialOf(dt)) return false;
    return offWeekly.indexOf(dt.getDay()) > -1;
  }

  var dateBtn = document.getElementById('opt-date');
  var dateVal = document.getElementById('date-val');
  var cal = document.getElementById('cal');
  var calTitle = document.getElementById('cal-title');
  var calGrid = document.getElementById('cal-grid');
  var calPrev = document.getElementById('cal-prev');
  var calNext = document.getElementById('cal-next');
  if (dateBtn && cal) {
    // «Сегодня» — по времени Баку (GMT+4), а не по часам посетителя: так из другой страны
    // ближайшая и последняя даты те же, что в текстах сайта и в чат-боте
    var today = (function () {
      try {
        var v = {};
        new Intl.DateTimeFormat('en-US', { timeZone: 'Asia/Baku', year: 'numeric', month: 'numeric', day: 'numeric' })
          .formatToParts(new Date()).forEach(function (x) { v[x.type] = x.value; });
        if (+v.year && +v.month && +v.day) return new Date(+v.year, +v.month - 1, +v.day);
      } catch (err) {}
      var d = new Date(); d.setHours(0, 0, 0, 0); return d;
    })();
    // Минимум 1 полный день на подготовку: сегодня заказ — завтра нельзя, ближайшая дата — послезавтра
    var minD = new Date(today); minD.setDate(minD.getDate() + 2);
    var maxD = new Date(today); maxD.setDate(maxD.getDate() + 60);
    var view = new Date(minD.getFullYear(), minD.getMonth(), 1);
    var mFmt = new Intl.DateTimeFormat(cfg.locale, { month: 'long', year: 'numeric' });
    var wdFmt = new Intl.DateTimeFormat(cfg.locale, { weekday: 'short' });
    function mIdx(d) { return d.getFullYear() * 12 + d.getMonth(); }
    function renderCal() {
      calTitle.textContent = mFmt.format(view);
      var html = '';
      for (var w = 0; w < 7; w++) { // 2024-01-01 — понедельник
        html += '<span class="cal-wd' + (w === 6 ? ' sun' : '') + '">' + wdFmt.format(new Date(2024, 0, 1 + w)) + '</span>';
      }
      var startIdx = (new Date(view.getFullYear(), view.getMonth(), 1).getDay() + 6) % 7;
      for (var b = 0; b < startIdx; b++) html += '<span></span>';
      var dim = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
      for (var d = 1; d <= dim; d++) {
        var dt = new Date(view.getFullYear(), view.getMonth(), d);
        var dis = dt < minD || dt > maxD || isClosed(dt);
        var sel = selDate && dt.getTime() === selDate.getTime();
        html += '<button type="button" class="cal-day' + (dis ? ' dis' : '') + (sel ? ' sel' : '') + '" data-d="' + d + '"' + (dis ? ' disabled' : '') + '>' + d + '</button>';
      }
      calGrid.innerHTML = html;
      calPrev.disabled = mIdx(view) <= mIdx(minD);
      calNext.disabled = mIdx(view) >= mIdx(maxD);
    }
    calGrid.addEventListener('click', function (e) {
      var b = e.target.closest('.cal-day');
      if (!b || b.disabled) return;
      selDate = new Date(view.getFullYear(), view.getMonth(), +b.getAttribute('data-d'));
      dateVal.textContent = fmtDate(selDate);
      dateVal.classList.add('has');
      cal.hidden = true;
      dateBtn.classList.remove('err');
      if (errBox && !document.querySelector('.modal .err')) errBox.hidden = true;
      refreshSlots();
      update();
    });
    calPrev.addEventListener('click', function () { view.setMonth(view.getMonth() - 1); renderCal(); });
    calNext.addEventListener('click', function () { view.setMonth(view.getMonth() + 1); renderCal(); });
    dateBtn.addEventListener('click', function () {
      cal.hidden = !cal.hidden;
      if (!cal.hidden) renderCal();
    });
    document.addEventListener('click', function (e) {
      if (!cal.hidden && !cal.contains(e.target) && !dateBtn.contains(e.target)) cal.hidden = true;
    });
  }

  // «Отправьте свой дизайн» — загрузка фото
  var upInput = document.getElementById('up-input');
  var upIdle = document.getElementById('up-idle');
  var upLoad = document.getElementById('up-load');
  var upDone = document.getElementById('up-done');
  var upErr = document.getElementById('up-err');
  var upThumb = document.getElementById('up-thumb');
  var upRemove = document.getElementById('up-remove');
  if (upInput && upIdle) {
    function upState(state, errText) {
      upIdle.hidden = state !== 'idle';
      upLoad.hidden = state !== 'load';
      upDone.hidden = state !== 'done';
      upErr.hidden = !errText;
      upErr.textContent = errText || '';
    }
    upIdle.addEventListener('click', function () { upInput.click(); });
    upRemove.addEventListener('click', function () {
      designUrl = '';
      upInput.value = '';
      upState('idle');
      update();
    });
    upInput.addEventListener('change', function () {
      var f = upInput.files && upInput.files[0];
      if (!f) return;
      if (['image/jpeg', 'image/png', 'image/webp'].indexOf(f.type) === -1) { upState('idle', cfg.errors.type); return; }
      if (f.size > 8 * 1024 * 1024) { upState('idle', cfg.errors.size); return; }
      upState('load');
      var fd = new FormData();
      fd.append('photo', f);
      fd.append('csrf', cfg.csrf);
      fetch(cfg.upload, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (res && res.ok && res.url) {
            designUrl = res.url.indexOf('http') === 0 ? res.url : location.origin + res.url;
            upThumb.src = URL.createObjectURL(f);
            upState('done');
            update();
          } else {
            upState('idle', cfg.errors[(res && res.error) || 'generic'] || cfg.errors.generic);
          }
        })
        .catch(function () { upState('idle', cfg.errors.generic); });
    });
  }
})();
// Hero slider (по слайду на категорию)
(function () {
  var track = document.getElementById('hero-track');
  if (!track) return;
  var slides = [].slice.call(track.children);
  var dots = [].slice.call(document.querySelectorAll('#hero-dots button'));
  var i = 0, timer = null;
  // фото слайда подставляем, когда он показывается (и заранее — для следующего)
  function load(k) {
    var img = slides[(k + slides.length) % slides.length].querySelector('img[data-src]');
    if (img) { img.src = img.getAttribute('data-src'); img.removeAttribute('data-src'); }
  }
  function go(n) {
    i = (n + slides.length) % slides.length;
    load(i); load(i + 1);
    slides.forEach(function (s, k) { s.classList.toggle('on', k === i); });
    dots.forEach(function (d, k) { d.classList.toggle('on', k === i); });
  }
  var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var engaged = false;   // автопрокрутка — только после первого действия посетителя
  function start() { stop(); if (engaged && !reduced) timer = setInterval(function () { go(i + 1); }, 5500); }
  function stop() { if (timer) clearInterval(timer); timer = null; }
  dots.forEach(function (d, k) {
    d.addEventListener('click', function () { go(k); start(); });
  });
  var prev = document.getElementById('hero-prev');
  var next = document.getElementById('hero-next');
  if (prev) prev.addEventListener('click', function () { go(i - 1); start(); });
  if (next) next.addEventListener('click', function () { go(i + 1); start(); });
  var hero = document.querySelector('.hero');
  hero.addEventListener('mouseenter', stop);
  hero.addEventListener('mouseleave', start);

  // Листание пальцем: горизонтальный жест переключает слайд,
  // вертикальный отдаём странице, чтобы не мешать прокрутке.
  var x0 = 0, y0 = 0, dx = 0, dy = 0, swiping = false;
  hero.addEventListener('touchstart', function (e) {
    if (e.touches.length !== 1) return;
    x0 = e.touches[0].clientX; y0 = e.touches[0].clientY;
    dx = dy = 0; swiping = true;
    stop();
  }, { passive: true });
  hero.addEventListener('touchmove', function (e) {
    if (!swiping) return;
    dx = e.touches[0].clientX - x0;
    dy = e.touches[0].clientY - y0;
  }, { passive: true });
  hero.addEventListener('touchend', function () {
    if (!swiping) return;
    swiping = false;
    if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) go(dx < 0 ? i + 1 : i - 1);
    start();
  }, { passive: true });

  // Пока посетитель ничего не сделал, слайды стоят: первый экран не перерисовывается
  // (Google считает LCP по самому крупному показанному элементу). После первого действия —
  // листаются сами, а фото второго слайда подгружается заранее.
  function engage() {
    if (engaged) return;
    engaged = true;
    ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach(function (ev) { window.removeEventListener(ev, engage); });
    load(i + 1);
    start();
  }
  ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach(function (ev) { window.addEventListener(ev, engage, { passive: true }); });
})();
// Reveal on scroll (content stays visible when IO is unavailable)
if ('IntersectionObserver' in window) {
  document.documentElement.classList.add('anim');
  var io = new IntersectionObserver(function (entries) {
    entries.forEach(function (en) {
      if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
    });
  }, { threshold: .12 });
  document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
}

// Просьба об отзыве в Google: покупатель оформил заказ на сайте (дата торта в
// localStorage 'vc-rev'), и на следующий день после торта зашёл снова — один раз
// показываем небольшое окно. Новым посетителям ничего не всплывает.
(function () {
  var KEY = 'vc-rev';
  // дату торта записывают форма заказа (выше) и чат-бот (assets/chat.js)
  window.vcRememberCake = function (d) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(String(d))) return;
    try {
      var old = JSON.parse(localStorage.getItem(KEY) || 'null');
      // ещё не спрошенный более ранний торт — спросим о нём, он раньше
      if (old && !old.s && old.d && old.d < d) return;
      localStorage.setItem(KEY, JSON.stringify({ d: d, s: 0 }));
    } catch (err) { /* без хранилища просто не напомним */ }
  };
  var box = document.getElementById('rv-ask');
  if (!box) return;
  var rec = null;
  try { rec = JSON.parse(localStorage.getItem(KEY) || 'null'); } catch (e) { return; }
  if (!rec || rec.s || !/^\d{4}-\d{2}-\d{2}$/.test(String(rec.d))) return;
  var p = rec.d.split('-');
  var due = new Date(+p[0], +p[1] - 1, +p[2] + 1);   // следующий день после торта
  var now = new Date();
  if (now < due) return;
  function done() {
    rec.s = 1;
    try { localStorage.setItem(KEY, JSON.stringify(rec)); } catch (e) {}
  }
  if (now - due > 45 * 864e5) { done(); return; }   // спустя полтора месяца уже не спрашиваем
  var html = document.documentElement;
  function close() {
    box.hidden = true;
    html.classList.remove('rv-open');
  }
  function show() {
    // не поверх оформления заказа, меню или чата — подождём
    if (document.querySelector('.modal-ov:not([hidden])') || /\b(vchat-open|menu-open)\b/.test(html.className)) {
      setTimeout(show, 4000);
      return;
    }
    done();   // показываем один раз, даже если окно просто закроют
    box.hidden = false;
    html.classList.add('rv-open');
  }
  box.addEventListener('click', function (e) {
    if (e.target.closest('[data-rv-close]')) close();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !box.hidden) close();
  });
  setTimeout(show, 2500);
})();
