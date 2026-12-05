(function () {
  'use strict';

  var leadDays = Number(document.currentScript.dataset.leadDays || 7);
  var dateInputs = 'input[type="date"][name="event_date"], input[type="date"]#bkDate';
  var istFormatter = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Kolkata', year: 'numeric', month: '2-digit', day: '2-digit'
  });

  function minimumDate(now) {
    var parts = {};
    istFormatter.formatToParts(now || new Date()).forEach(function (part) { parts[part.type] = part.value; });
    var date = new Date(Date.UTC(+parts.year, +parts.month - 1, +parts.day + leadDays));
    return date.toISOString().slice(0, 10);
  }

  window.EllcyBookingDate = { minimumDate: minimumDate, leadDays: leadDays };

  function validate(input) {
    var minimumValue = minimumDate();
    input.min = minimumValue;
    if (!input.value || input.value >= minimumValue) {
      input.setCustomValidity('');
      return true;
    }
    input.setCustomValidity('Choose an event date from ' + minimumValue + ' onwards.');
    return false;
  }

  function applyPolicy(root) {
    (root || document).querySelectorAll(dateInputs).forEach(function (input) {
      input.min = minimumDate();
      if (input.dataset.ellcyDatePolicy === 'ready') return;
      input.dataset.ellcyDatePolicy = 'ready';
      input.addEventListener('input', function () { validate(input); });
      input.addEventListener('change', function () { validate(input); });
      input.addEventListener('focus', function () { validate(input); });
    });
  }

  document.addEventListener('DOMContentLoaded', function () { applyPolicy(document); });
  document.addEventListener('submit', function (event) {
    applyPolicy(event.target);
    var invalid = Array.from(event.target.querySelectorAll(dateInputs)).find(function (input) {
      return !validate(input);
    });
    if (invalid) {
      event.preventDefault();
      event.stopImmediatePropagation();
      invalid.reportValidity();
      invalid.focus();
    }
  }, true);
})();
