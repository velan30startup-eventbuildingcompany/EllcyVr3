(function () {
  'use strict';
  var endpoint = new URL('../api/csrf', document.currentScript.src);
  window.EllcySecurity = {
    protectFormData: function (data) {
      return fetch(endpoint, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })
        .then(function (response) {
          if (!response.ok) throw new Error('Could not prepare the form.');
          return response.json();
        })
        .then(function (payload) {
          if (!payload.success || typeof payload.csrf_token !== 'string') throw new Error('Missing form token.');
          data.set('csrf_token', payload.csrf_token);
          return data;
        });
    }
  };
})();
