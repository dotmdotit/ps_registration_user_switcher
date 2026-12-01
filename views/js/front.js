/**
 * Registration user switcher: sposta "Sei" in cima al form, raggruppa i campi in riquadri
 * e li mostra solo ai tipi di cliente che li chiedono. I campi nascosti sono disabilitati,
 * quindi non vengono inviati.
 *
 * @author dotm.it
 * @license MIT (vedi LICENSE)
 */
(function () {
  function init() {
    var conf = window.dotmregistrationuserswitcher || {};
    var name = conf.field || 'drus_type';
    var boxes = conf.boxes || [];
    if (conf.color) document.documentElement.style.setProperty('--drus-accent', conf.color);
    document.querySelectorAll('select[name="' + name + '"]').forEach(function (select) {
      var form = select.form;
      if (!form || form.dataset.drusDone) return;
      form.dataset.drusDone = '1';
      var typeGroup = select.closest('.form-group');
      if (!typeGroup) return;
      typeGroup.classList.add('drus-type');
      // prima di PrestaShop 8 il campo arriva in fondo al form: lo porto in cima
      var first = form.querySelector('.form-group');
      if (first && first !== typeGroup && first.parentNode === typeGroup.parentNode) first.parentNode.insertBefore(typeGroup, first);
      var anchor = typeGroup;
      var built = [];
      boxes.forEach(function (b) {
        var items = b.fields.map(function (n) {
          var input = form.querySelector('[name="' + n + '"]');
          var group = input && input.closest('.form-group');
          return group ? { input: input, group: group } : null;
        }).filter(Boolean);
        if (!items.length) return;
        var box = document.createElement('div');
        box.className = 'drus-box ' + (b.cls || '');
        if (b.title) { var t = document.createElement('p'); t.className = 'drus-box__title'; t.textContent = b.title; box.appendChild(t); }
        if (b.help) { var h = document.createElement('p'); h.className = 'drus-box__help'; h.textContent = b.help; box.appendChild(h); }
        items.forEach(function (it) {
          it.group.classList.add('drus-field');
          if (b.required) {
            var label = it.group.querySelector('label');
            if (label) label.classList.add('required');
            it.group.querySelectorAll('.form-control-comment').forEach(function (c) { c.classList.add('drus-hide'); });
          }
          box.appendChild(it.group);
        });
        anchor.parentNode.insertBefore(box, anchor.nextSibling);
        anchor = box;
        built.push({ box: box, items: items, types: b.types, required: b.required });
      });
      function sync() {
        built.forEach(function (b) {
          var on = b.types.indexOf(select.value) > -1;
          b.box.hidden = !on;
          b.box.classList.toggle('is-open', on);
          b.items.forEach(function (it) { it.input.disabled = !on; it.input.required = on && b.required; });
        });
      }
      select.addEventListener('change', function () {
        sync();
        var open = built.filter(function (b) { return !b.box.hidden; })[0];
        if (open && !open.items[0].input.value) open.items[0].input.focus();
      });
      sync();
    });
  }
  if (document.readyState !== 'loading') init(); else document.addEventListener('DOMContentLoaded', init);
  if (window.prestashop && typeof prestashop.on === 'function') prestashop.on('updatedCheckout', init);
})();
