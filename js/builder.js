document.addEventListener('DOMContentLoaded', function () {
  var inputs = document.querySelectorAll('.stem input[type="number"]');
  var totalEl = document.getElementById('builder-total');
  var palette = document.getElementById('palette');
  var stems = document.querySelectorAll('.stem');

  function updateTotal() {
    var total = 0;
    inputs.forEach(function (input) {
      var qty = parseInt(input.value, 10);
      var max = parseInt(input.max, 10) || 50;
      if (isNaN(qty) || qty < 0) { qty = 0; }
      if (qty > max) { qty = max; }
      total += qty * parseFloat(input.dataset.price);
    });
    totalEl.textContent = total.toFixed(2) + ' сом';
  }

  inputs.forEach(function (input) {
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
