(function () {
  'use strict';
  var script = document.currentScript;
  var cartUrl = script.dataset.cartUrl;
  if (!cartUrl) return;

  function clean(value) {
    return typeof value === 'string' ? value.replace(/[\u0000-\u001f\u007f]/g, ' ').trim().slice(0, 120) : '';
  }

  function cartLines() {
    try {
      var items = JSON.parse(localStorage.getItem('ellcy_cart') || '[]');
      return Array.isArray(items) ? items.map(function (item) {
        if (!item || !clean(item.title)) return null;
        var quantity = Math.min(9999, Math.max(1, Math.floor(Number(item.quantity || item.qty) || 1)));
        return [clean(item.title), clean(item.package), clean(item.slot)].filter(Boolean).join(' · ') +
          (quantity > 1 ? ' × ' + quantity : '');
      }).filter(Boolean) : [];
    } catch (error) { return []; }
  }

  function paragraph(message) {
    var element = document.createElement('p');
    element.textContent = message;
    return element;
  }

  function openDialog(title, content, selectable) {
    var dialog = document.createElement('dialog');
    dialog.className = 'ellcy-share-dialog';
    dialog.setAttribute('aria-label', title);
    var heading = document.createElement('h2');
    heading.textContent = title;
    dialog.append(heading, content);
    var form = document.createElement('form');
    form.method = 'dialog';
    var close = document.createElement('button');
    close.type = 'submit';
    close.textContent = 'Close';
    form.append(close);
    dialog.append(form);
    dialog.addEventListener('close', function () { dialog.remove(); }, { once: true });
    document.body.append(dialog);
    dialog.showModal();
    if (selectable) { selectable.focus(); selectable.select(); }
  }

  function showCopy(value) {
    var body = document.createElement('div');
    var input = document.createElement('textarea');
    input.readOnly = true;
    input.value = value;
    input.setAttribute('aria-label', 'Cart link or summary');
    body.append(paragraph('Copy this and send it to anyone you want to share your selection with.'), input);
    openDialog('Share cart', body, input);
  }

  async function share() {
    var lines = cartLines();
    if (!lines.length) {
      openDialog('Share cart', paragraph('Add a service to your cart before sharing it.'));
      return;
    }
    var link = new URL(cartUrl);
    link.hash = 'shared-cart=' + encodeURIComponent(JSON.stringify(lines));
    var shareableLink = link.href.length <= 4000 && lines.length <= 30 ? link.href : '';
    var value = shareableLink || 'ELLCY cart selection\n\n' + lines.join('\n') + '\n\n' + cartUrl;
    try {
      if (typeof navigator.share === 'function') {
        await navigator.share(shareableLink ? { title: 'ELLCY cart selection', url: shareableLink } : { text: value });
        return;
      }
    } catch (error) {
      if (error.name === 'AbortError') return;
    }
    try {
      await navigator.clipboard.writeText(value);
      openDialog('Share cart', paragraph(shareableLink ? 'Cart link copied.' : 'Cart summary copied.'));
    } catch (error) { showCopy(value); }
  }

  function showSharedSelection() {
    var prefix = '#shared-cart=';
    if (!location.hash.startsWith(prefix) || location.hash.length > 4000) return;
    try {
      var lines = JSON.parse(decodeURIComponent(location.hash.slice(prefix.length)));
      if (!Array.isArray(lines) || !lines.length || lines.length > 30 ||
          !lines.every(function (line) { return typeof line === 'string' && line.length <= 400; })) return;
      var body = document.createElement('div');
      var list = document.createElement('ul');
      lines.forEach(function (line) {
        var item = document.createElement('li');
        item.textContent = line;
        list.append(item);
      });
      body.append(list, paragraph('This is a shared selection. It has not changed your own cart. Browse services for current prices and availability.'));
      var browse = document.createElement('a');
      browse.href = new URL('services', new URL('./', cartUrl));
      browse.textContent = 'Browse services';
      body.append(browse);
      openDialog('Shared ELLCY cart', body);
    } catch (error) { /* Ignore malformed shared links. */ }
  }

  function init() {
    var button = document.getElementById('shareCart');
    if (!button) return;
    button.addEventListener('click', share);
    button.hidden = false;
    showSharedSelection();
    window.addEventListener('hashchange', showSharedSelection);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
