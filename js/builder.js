document.addEventListener('DOMContentLoaded', function () {
  var inputs = document.querySelectorAll('.stem input[type="number"]');
  var totalEl = document.getElementById('builder-total');
  var countEl = document.getElementById('builder-count');
  var palette = document.getElementById('palette');
  var stems = document.querySelectorAll('.stem');
  var limitEl = document.getElementById('builder-limit');
  var barEl = document.getElementById('builder-bar');
  var submitButtons = document.querySelectorAll('button[name="action"]');
  var MAX_STEMS = 100; // the server checks the same limit

  function qtyOf(input) {
    var qty = parseInt(input.value, 10);
    var max = parseInt(input.max, 10) || 50;
    if (isNaN(qty) || qty < 0) { qty = 0; }
    if (qty > max) { qty = max; }
    return qty;
  }

  function stemCount() {
    var count = 0;
    inputs.forEach(function (input) { count += qtyOf(input); });
    return count;
  }

  function updateTotal() {
    var total = 0;
    var count = 0;
    inputs.forEach(function (input) {
      var qty = qtyOf(input);
      total += qty * parseFloat(input.dataset.price);
      count += qty;
      input.closest('.stem').classList.toggle('is-selected', qty > 0);
    });
    totalEl.textContent = total.toFixed(2) + ' сом';
    if (countEl) { countEl.textContent = count; }

    // Too many stems: say it now, not after the form is sent.
    var tooMany = count > MAX_STEMS;
    if (limitEl) { limitEl.hidden = !tooMany; }
    submitButtons.forEach(function (button) { button.disabled = tooMany; });

    if (barEl) {
      barEl.hidden = count === 0;
      document.getElementById('builder-bar-count').textContent = count;
      document.getElementById('builder-bar-total').textContent = totalEl.textContent;
    }
    renderPicked();
  }

  // List of chosen stems in "Your bouquet", each with a × to remove it.
  // Names are set with textContent, so they can never be read as HTML.
  var pickedEl = document.getElementById('builder-picked');
  function renderPicked() {
    if (!pickedEl) { return; }
    pickedEl.textContent = '';
    inputs.forEach(function (input) {
      var qty = qtyOf(input);
      if (qty === 0) { return; }

      var li = document.createElement('li');
      var label = document.createElement('span');
      label.textContent = qty + ' × ' + input.dataset.name;

      var remove = document.createElement('button');
      remove.type = 'button';
      remove.className = 'builder-remove';
      remove.textContent = '×';
      remove.setAttribute('aria-label', 'Remove ' + input.dataset.name);
      remove.addEventListener('click', function () {
        input.value = 0;
        updateTotal();
      });

      li.appendChild(label);
      li.appendChild(remove);
      pickedEl.appendChild(li);
    });
  }

  function addStepper(input) {
    var wrap = document.createElement('span');
    wrap.className = 'qty';

    var minus = document.createElement('button');
    minus.type = 'button';
    minus.textContent = '−';
    minus.setAttribute('aria-label', 'One less');

    var plus = document.createElement('button');
    plus.type = 'button';
    plus.textContent = '+';
    plus.setAttribute('aria-label', 'One more');

    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(minus);
    wrap.appendChild(input);
    wrap.appendChild(plus);

    function change(delta) {
      if (delta > 0 && stemCount() >= MAX_STEMS) { return; }
      var max = parseInt(input.max, 10) || 50;
      input.value = Math.max(0, Math.min(max, qtyOf(input) + delta));
      updateTotal();
    }
    minus.addEventListener('click', function () { change(-1); });
    plus.addEventListener('click', function () { change(1); });
  }

  inputs.forEach(function (input) {
    addStepper(input);
    input.addEventListener('input', updateTotal);
  });

  palette.addEventListener('change', function () {
    stems.forEach(function (li) {
      var p = li.dataset.palette;
      var show = palette.value === '' || p === palette.value || p === 'neutral';
      li.style.display = show ? '' : 'none';
    });
  });

  updateTotal();
});

