(function () {
  'use strict';
  var fa = function (s) { return String(s).replace(/\d/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };

  // mobile nav
  var toggle = document.querySelector('.nav-toggle');
  var links = document.getElementById('nav-links');
  if (toggle && links) {
    toggle.addEventListener('click', function () {
      var open = links.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    links.addEventListener('click', function (e) {
      if (e.target.closest('a')) { links.classList.remove('open'); toggle.setAttribute('aria-expanded', 'false'); }
    });
  }

  // testimonial slider buttons
  var track = document.querySelector('[data-slider]');
  document.querySelectorAll('[data-slide]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!track) return;
      var card = track.firstElementChild;
      var step = card ? card.getBoundingClientRect().width + 20 : 300;
      // RTL: "next" moves toward the left
      track.scrollBy({ left: -step * parseInt(b.dataset.slide, 10), behavior: 'smooth' });
    });
  });

  // copy to clipboard
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy');
      var done = function () {
        var old = b.innerHTML;
        b.classList.add('done');
        b.querySelector('span') ? b.querySelector('span').textContent = 'کپی شد' : null;
        setTimeout(function () { b.classList.remove('done'); b.innerHTML = old; }, 1600);
      };
      if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(text).then(done);
      } else {
        var t = document.createElement('textarea');
        t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
        document.body.appendChild(t); t.select();
        try { document.execCommand('copy'); done(); } catch (e) {}
        document.body.removeChild(t);
      }
    });
  });

  // receipt drop zone with preview
  document.querySelectorAll('.drop').forEach(function (zone) {
    var input = zone.querySelector('input[type=file]');
    var label = zone.querySelector('[data-drop-label]');
    var preview = zone.querySelector('.drop-preview');
    var show = function () {
      var f = input.files && input.files[0];
      if (!f) return;
      if (label) label.textContent = f.name;
      if (preview) {
        if (f.type.indexOf('image/') === 0) { preview.src = URL.createObjectURL(f); preview.hidden = false; }
        else preview.hidden = true;
      }
    };
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('drag'); }); });
    ['dragleave', 'drop'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('drag'); }); });
    zone.addEventListener('drop', function (e) {
      if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; show(); }
    });
  });

  // ------------------------------------------------------------ booking calendar
  var cal = document.getElementById('calendar');
  if (!cal) return;
  var days = JSON.parse(document.getElementById('days-data').textContent || '[]');
  var dateInput = document.getElementById('slot_date');
  var timeInput = document.getElementById('slot_time');
  var timesBox = document.getElementById('times');
  var picked = document.getElementById('picked');
  var title = document.getElementById('cal-title');
  var prev = document.getElementById('cal-prev');
  var next = document.getElementById('cal-next');
  var submit = document.getElementById('book-submit');

  // group days by Jalali month
  var months = [];
  days.forEach(function (d) {
    var key = d.jy + '-' + d.jm;
    var m = months[months.length - 1];
    if (!m || m.key !== key) { m = { key: key, name: d.month + ' ' + fa(d.jy), days: [] }; months.push(m); }
    m.days.push(d);
  });
  var mi = 0;
  var selDate = dateInput.value || '';
  var selTime = timeInput.value || '';
  if (selDate) months.forEach(function (m, i) { m.days.forEach(function (d) { if (d.date === selDate) mi = i; }); });
  else {
    // open on the first month that has a free slot
    for (var i = 0; i < months.length; i++) {
      if (months[i].days.some(function (d) { return d.slots.length; })) { mi = i; break; }
    }
  }

  var wd = ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'];

  function render() {
    var m = months[mi];
    if (!m) { cal.innerHTML = '<p class="hint">در حال حاضر زمان خالی برای مشاوره وجود ندارد.</p>'; return; }
    title.textContent = m.name;
    prev.disabled = mi === 0;
    next.disabled = mi === months.length - 1;
    var html = '';
    wd.forEach(function (w) { html += '<div class="cal-wd" aria-hidden="true">' + w + '</div>'; });
    // leading blanks: from day 1 of month (may be before today)
    var first = m.days[0];
    var lead = (first.weekday - (first.jd - 1) % 7 + 7) % 7;
    for (var b = 0; b < lead; b++) html += '<span class="cal-day cal-empty"></span>';
    for (var x = 1; x < first.jd; x++) html += '<span class="cal-day" aria-hidden="true">' + fa(x) + '</span>';
    m.days.forEach(function (d, idx) {
      var on = d.slots.length > 0;
      var cls = 'cal-day' + (on ? ' on' : '') + (d.date === selDate ? ' sel' : '') + (idx === 0 && mi === 0 ? ' today' : '');
      if (on) {
        html += '<button type="button" class="' + cls + '" data-date="' + d.date + '" aria-pressed="' + (d.date === selDate) + '" aria-label="' + d.label + '، ' + fa(d.slots.length) + ' زمان خالی">' + fa(d.jd) + '</button>';
      } else {
        html += '<span class="' + cls + '" aria-label="' + d.label + '، زمان خالی ندارد">' + fa(d.jd) + '</span>';
      }
    });
    cal.innerHTML = html;
    renderTimes();
  }

  function dayOf(date) {
    for (var i = 0; i < days.length; i++) if (days[i].date === date) return days[i];
    return null;
  }

  function renderTimes() {
    var d = dayOf(selDate);
    if (!d) { timesBox.innerHTML = '<p class="hint">اول یک روز را از تقویم انتخاب کن. روزهای روشن زمان خالی دارند.</p>'; updatePicked(); return; }
    var html = '';
    d.slots.forEach(function (t) {
      html += '<button type="button" class="time-btn' + (t === selTime ? ' sel' : '') + '" data-time="' + t + '" aria-pressed="' + (t === selTime) + '">' + fa(t) + '</button>';
    });
    timesBox.innerHTML = html;
    updatePicked();
  }

  function updatePicked() {
    var d = dayOf(selDate);
    if (d && selTime) {
      picked.textContent = 'زمان انتخاب‌شده: ' + d.label + '، ساعت ' + fa(selTime);
      picked.classList.add('ok');
    } else {
      picked.textContent = 'هنوز زمانی انتخاب نشده است.';
      picked.classList.remove('ok');
    }
    dateInput.value = d ? selDate : '';
    timeInput.value = d && selTime ? selTime : '';
    if (submit) submit.disabled = !(d && selTime);
  }

  cal.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-date]');
    if (!b) return;
    selDate = b.dataset.date; selTime = '';
    render();
    var first = timesBox.querySelector('button');
    if (first) first.focus();
  });
  timesBox.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-time]');
    if (!b) return;
    selTime = b.dataset.time;
    renderTimes();
  });
  prev.addEventListener('click', function () { if (mi > 0) { mi--; render(); } });
  next.addEventListener('click', function () { if (mi < months.length - 1) { mi++; render(); } });

  // live price for the chosen consultation type
  var priceOut = document.getElementById('type-price');
  document.querySelectorAll('input[name=type_id]').forEach(function (r) {
    r.addEventListener('change', function () { if (priceOut) priceOut.textContent = r.dataset.price; });
  });

  render();
})();
