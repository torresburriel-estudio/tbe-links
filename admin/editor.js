/* TBE Links: content editor. No dependencies. */
(function () {
  'use strict';

  var root = document.getElementById('tbe-links-editor');
  var form = document.getElementById('tbe-links-form');
  var field = document.getElementById('tbe-links-data');
  var t = window.tbeLinksI18n || {};
  if (!root || !form || !field) { return; }

  function fmt(text) {
    var args = Array.prototype.slice.call(arguments, 1);
    var i = 0;
    return String(text)
      .replace(/%(\d)\$[sd]/g, function (_, n) { return args[Number(n) - 1]; })
      .replace(/%[sd]/g, function () { return args[i++]; });
  }

  var state;
  try { state = JSON.parse(root.getAttribute('data-state') || '{}'); } catch (e) { state = {}; }
  state.profile = state.profile || {};
  ['groups', 'social', 'footer'].forEach(function (k) { state[k] = Array.isArray(state[k]) ? state[k] : []; });
  state.groups.forEach(function (g) {
    g.links = Array.isArray(g.links) ? g.links : [];
    g.links.forEach(function (l) { if (l.active === undefined) { l.active = true; } });
  });

  var dirty = false;
  var counter = 0;

  var live = document.createElement('div');
  live.className = 'screen-reader-text';
  live.setAttribute('aria-live', 'polite');
  document.body.appendChild(live);
  function announce(text) { live.textContent = ''; setTimeout(function () { live.textContent = text; }, 50); }

  /* ---------- DOM helpers ---------- */

  function el(tag, attrs, children) {
    var node = document.createElement(tag);
    Object.keys(attrs || {}).forEach(function (key) {
      var value = attrs[key];
      if (key === 'text') { node.textContent = value; }
      else if (key.indexOf('on') === 0) { node.addEventListener(key.slice(2), value); }
      else if (value === true) { node.setAttribute(key, ''); }
      else if (value !== false && value !== undefined && value !== null) { node.setAttribute(key, value); }
    });
    (children || []).forEach(function (c) { if (c) { node.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); } });
    return node;
  }

  function input(label, obj, key, opts) {
    opts = opts || {};
    var id = 'tbe-links-f' + (++counter);
    return el('div', { class: 'tb-field' }, [
      el('label', { class: 'tb-label', for: id, text: label }),
      opts.help ? el('span', { class: 'tb-help', id: id + '-help', text: opts.help }) : null,
      el('input', {
        id: id, type: opts.type || 'text', class: 'tb-input', value: obj[key] || '', autocomplete: 'off',
        spellcheck: opts.type === 'url' ? 'false' : false,
        'aria-describedby': opts.help ? id + '-help' : false,
        'data-focus': opts.focus || false,
        oninput: function (ev) { obj[key] = ev.target.value; dirty = true; }
      })
    ]);
  }

  function check(label, obj, key) {
    var id = 'tbe-links-f' + (++counter);
    return el('div', { class: 'tbe-links__opt' }, [
      el('input', { id: id, type: 'checkbox', checked: !!obj[key], onchange: function (ev) { obj[key] = ev.target.checked; dirty = true; } }),
      el('label', { for: id, text: label })
    ]);
  }

  function button(text, action, focus, removes) {
    return el('button', {
      type: 'button', class: 'tb-btn tb-btn--secondary tb-btn--compact' + (removes ? ' tbe-links__remove' : ''),
      'data-focus': focus || false, onclick: action
    }, [text]);
  }

  function move(list, i, delta) {
    var j = i + delta;
    if (j < 0 || j >= list.length) { return; }
    var tmp = list[i]; list[i] = list[j]; list[j] = tmp;
    dirty = true;
  }

  function label(obj, fallback) { return (obj.title || '').trim() || fallback; }

  /* ---------- Rendering ---------- */

  function render(focus) {
    counter = 0;
    root.innerHTML = '';
    root.appendChild(headerSection());
    root.appendChild(groupsSection());
    root.appendChild(listSection('social', t.social, t.socialItem, t.addSocial));
    root.appendChild(listSection('footer', t.footer, t.footerItem, t.addFooter));
    if (focus) {
      var target = root.querySelector('[data-focus="' + focus + '"]');
      if (target) { target.focus(); }
    }
  }

  function headerSection() {
    var p = state.profile;
    return el('section', { class: 'tbe-links__section', 'aria-labelledby': 'tbe-links-s-header' }, [
      el('h2', { class: 'tb-heading', id: 'tbe-links-s-header', text: t.header }),
      el('div', { class: 'tb-surface tbe-links__fields' }, [
        input(t.name, p, 'name'),
        input(t.subtitle, p, 'subtitle', { help: t.subtitleHelp }),
        input(t.description, p, 'description')
      ])
    ]);
  }

  function groupsSection() {
    var list = el('div', { class: 'tbe-links__groups' });
    state.groups.forEach(function (group, g) { list.appendChild(groupBlock(group, g)); });
    return el('section', { class: 'tbe-links__section', 'aria-labelledby': 'tbe-links-s-links' }, [
      el('h2', { class: 'tb-heading', id: 'tbe-links-s-links', text: t.links }),
      el('p', { text: t.linksHelp }),
      list,
      button(t.addBlock, function () {
        state.groups.push({ title: '', links: [{ title: '', url: 'https://', active: true, _open: true }] });
        dirty = true;
        render('group-' + (state.groups.length - 1) + '-title');
        announce(t.added);
      }, 'add-group')
    ]);
  }

  function groupBlock(group, g) {
    var name = label(group, fmt(t.untitledBlock, g + 1));
    var links = el('ol', { class: 'tbe-links__list' });
    group.links.forEach(function (link, l) { links.appendChild(linkBlock(group, g, link, l)); });
    return el('fieldset', { class: 'tbe-links__group' }, [
      el('legend', { class: 'tbe-links__legend', text: name }),
      el('div', { class: 'tbe-links__bar' }, [
        input(t.blockTitle, group, 'title', { focus: 'group-' + g + '-title', help: t.blockTitleHelp }),
        el('div', { class: 'tbe-links__buttons', role: 'group', 'aria-label': fmt(t.reorder, name) }, [
          g > 0 ? button(t.moveBlockUp, function () { move(state.groups, g, -1); render('group-' + (g - 1) + '-up'); announce(fmt(t.movedUp, name)); }, 'group-' + g + '-up') : null,
          g < state.groups.length - 1 ? button(t.moveBlockDown, function () { move(state.groups, g, 1); render('group-' + (g + 1) + '-down'); announce(fmt(t.movedDown, name)); }, 'group-' + g + '-down') : null,
          button(t.deleteBlock, function () {
            if (!window.confirm(fmt(t.confirmBlock, name, group.links.length))) { return; }
            state.groups.splice(g, 1); dirty = true;
            render(state.groups.length ? 'group-' + Math.max(0, g - 1) + '-title' : 'add-group');
            announce(fmt(t.deleted, name));
          }, null, true)
        ])
      ]),
      links,
      button(t.addLink, function () {
        group.links.push({ title: '', url: 'https://', active: true, _open: true });
        dirty = true;
        render('link-' + g + '-' + (group.links.length - 1) + '-title');
        announce(t.added);
      })
    ]);
  }

  function linkBlock(group, g, link, l) {
    var name = label(link, fmt(t.untitledLink, l + 1));
    var base = 'link-' + g + '-' + l;
    var marks = (link.active ? '' : ' ' + t.hidden) + (link.featured ? ' ' + t.featuredMark : '');
    var fold = el('details', { class: 'tbe-links__fold', open: !!link._open, ontoggle: function (ev) { link._open = ev.target.open; } }, [
      el('summary', { 'data-focus': base + '-summary' }, [
        el('span', { class: 'tbe-links__summary-title', text: name + marks }),
        el('span', { class: 'tbe-links__summary-url', text: link.url || t.noAddress })
      ]),
      el('fieldset', {}, [
        el('legend', { class: 'screen-reader-text', text: fmt(t.dataOf, name) }),
        el('div', { class: 'tbe-links__fields' }, [
          input(t.title, link, 'title', { focus: base + '-title' }),
          input(t.description, link, 'description', { help: t.descriptionHelp }),
          input(t.address, link, 'url', { type: 'url', help: t.addressHelp })
        ]),
        el('div', { class: 'tbe-links__options' }, [check(t.visible, link, 'active'), check(t.featured, link, 'featured')])
      ])
    ]);
    fold.addEventListener('input', function () {
      fold.querySelector('.tbe-links__summary-title').textContent = label(link, fmt(t.untitledLink, l + 1)) + marks;
      fold.querySelector('.tbe-links__summary-url').textContent = link.url || t.noAddress;
    });
    return el('li', { class: 'tb-surface tbe-links__link' + (link.active ? '' : ' tbe-links__link--hidden') }, [
      fold,
      el('div', { class: 'tbe-links__buttons', role: 'group', 'aria-label': fmt(t.reorder, name) }, [
        l > 0 ? button(t.moveUp, function () { move(group.links, l, -1); render('link-' + g + '-' + (l - 1) + '-up'); announce(fmt(t.movedUp, name)); }, base + '-up') : null,
        l < group.links.length - 1 ? button(t.moveDown, function () { move(group.links, l, 1); render('link-' + g + '-' + (l + 1) + '-down'); announce(fmt(t.movedDown, name)); }, base + '-down') : null,
        button(t.delete, function () {
          if (!window.confirm(fmt(t.confirmLink, name))) { return; }
          group.links.splice(l, 1); dirty = true;
          render(group.links.length ? 'link-' + g + '-' + Math.max(0, l - 1) + '-summary' : 'group-' + g + '-title');
          announce(fmt(t.deleted, name));
        }, null, true)
      ])
    ]);
  }

  function listSection(key, title, singular, addText) {
    var list = state[key];
    var rows = el('ol', { class: 'tbe-links__rows' });
    list.forEach(function (item, i) {
      var name = label(item, singular + ' ' + (i + 1));
      var base = key + '-' + i;
      rows.appendChild(el('li', { class: 'tb-surface tbe-links__row' }, [
        input(t.name, item, 'title', { focus: base + '-title' }),
        input(t.address, item, 'url', { type: 'url' }),
        el('div', { class: 'tbe-links__buttons', role: 'group', 'aria-label': fmt(t.reorder, name) }, [
          i > 0 ? button(t.moveUp, function () { move(list, i, -1); render(key + '-' + (i - 1) + '-up'); announce(fmt(t.movedUp, name)); }, base + '-up') : null,
          i < list.length - 1 ? button(t.moveDown, function () { move(list, i, 1); render(key + '-' + (i + 1) + '-down'); announce(fmt(t.movedDown, name)); }, base + '-down') : null,
          button(t.delete, function () {
            list.splice(i, 1); dirty = true;
            render(list.length ? key + '-' + Math.max(0, i - 1) + '-title' : 'add-' + key);
            announce(fmt(t.deleted, name));
          }, null, true)
        ])
      ]));
    });
    return el('section', { class: 'tbe-links__section', 'aria-labelledby': 'tbe-links-s-' + key }, [
      el('h2', { class: 'tb-heading', id: 'tbe-links-s-' + key, text: title }),
      rows,
      button(addText, function () {
        list.push({ title: '', url: 'https://' });
        dirty = true;
        render(key + '-' + (list.length - 1) + '-title');
        announce(t.added);
      }, 'add-' + key)
    ]);
  }

  /* ---------- Submit ---------- */

  form.addEventListener('submit', function () {
    field.value = JSON.stringify(state);
    dirty = false;
  });

  window.addEventListener('beforeunload', function (ev) {
    if (dirty) { ev.preventDefault(); ev.returnValue = ''; }
  });

  render();

  var errors = document.getElementById('tbe-links-errors');
  if (errors) { errors.focus(); dirty = true; }
})();
