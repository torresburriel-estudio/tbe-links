/* TBE Links: logo picker on the settings screen. */
(function () {
  'use strict';

  var choose = document.getElementById('tbe-links-logo-choose');
  var remove = document.getElementById('tbe-links-logo-remove');
  var idField = document.getElementById('tbe-links-logo-id');
  var preview = document.getElementById('tbe-links-logo-preview');
  var t = window.tbeLinksSettings || {};
  if (!choose || !idField || !preview || !window.wp || !wp.media) { return; }

  var frame;

  choose.addEventListener('click', function () {
    if (!frame) {
      frame = wp.media({ title: t.choose, button: { text: t.use }, library: { type: 'image' }, multiple: false });
      frame.on('select', function () {
        var item = frame.state().get('selection').first().toJSON();
        idField.value = item.id;
        var src = (item.sizes && item.sizes.medium ? item.sizes.medium.url : item.url);
        preview.innerHTML = '';
        var img = document.createElement('img');
        img.src = src;
        img.alt = '';
        preview.appendChild(img);
        preview.hidden = false;
        remove.hidden = false;
        choose.focus();
      });
    }
    frame.open();
  });

  remove.addEventListener('click', function () {
    idField.value = '0';
    preview.innerHTML = '';
    preview.hidden = true;
    remove.hidden = true;
    choose.focus();
  });
})();
