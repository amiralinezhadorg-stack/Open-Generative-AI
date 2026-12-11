(function () {
  'use strict';
  var csrf = (document.querySelector('meta[name=csrf]') || {}).content || '';

  // confirm dangerous buttons
  document.addEventListener('click', function (e) {
    var b = e.target.closest('[data-confirm]');
    if (b && !confirm(b.getAttribute('data-confirm'))) e.preventDefault();
  });

  // copy buttons
  document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var text = b.getAttribute('data-copy');
      var ok = function () { b.classList.add('done'); setTimeout(function () { b.classList.remove('done'); }, 1400); };
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(ok);
      else { var t = document.createElement('textarea'); t.value = text; document.body.appendChild(t); t.select(); document.execCommand('copy'); document.body.removeChild(t); ok(); }
    });
  });

  // ------------------------------------------------------------ blog editor
  var area = document.getElementById('ed-area');
  if (!area) return;
  var html = document.getElementById('ed-html');
  var file = document.getElementById('ed-file');
  var form = document.getElementById('post-form');
  var htmlMode = false;
  document.execCommand('defaultParagraphSeparator', false, 'p');

  document.querySelectorAll('.ed-bar button').forEach(function (b) {
    b.addEventListener('mousedown', function (e) { e.preventDefault(); });
    b.addEventListener('click', function () {
      var cmd = b.dataset.cmd;
      if (cmd === 'html') {
        htmlMode = !htmlMode;
        if (htmlMode) { html.value = area.innerHTML; area.hidden = true; html.hidden = false; }
        else { area.innerHTML = html.value; html.hidden = true; area.hidden = false; }
        b.classList.toggle('on', htmlMode);
        return;
      }
      if (htmlMode) return;
      area.focus();
      if (cmd === 'link') {
        var u = prompt('آدرس لینک (با https://)');
        if (u) document.execCommand('createLink', false, u);
      } else if (cmd === 'image') {
        file.click();
      } else if (cmd === 'formatBlock') {
        document.execCommand('formatBlock', false, '<' + b.dataset.val + '>');
      } else {
        document.execCommand(cmd, false, null);
      }
    });
  });

  // paste as plain text to avoid foreign styles
  area.addEventListener('paste', function (e) {
    e.preventDefault();
    var text = (e.clipboardData || window.clipboardData).getData('text/plain');
    var paras = text.split(/\n{2,}/).map(function (p) {
      return '<p>' + p.replace(/[&<>]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c]; }).replace(/\n/g, '<br>') + '</p>';
    }).join('');
    document.execCommand('insertHTML', false, paras);
  });

  file.addEventListener('change', function () {
    if (!file.files.length) return;
    var fd = new FormData();
    fd.append('file', file.files[0]);
    fd.append('_csrf', csrf);
    fetch('upload.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j.error) { alert(j.error); return; }
        area.focus();
        document.execCommand('insertHTML', false, '<figure><img src="' + j.url + '" alt=""></figure><p><br></p>');
      })
      .catch(function () { alert('بارگذاری تصویر ناموفق بود.'); })
      .finally(function () { file.value = ''; });
  });

  form.addEventListener('submit', function () {
    if (!htmlMode) html.value = area.innerHTML;
  });
})();
