/**
 * PORTFOLIOHUB — notification passagère : window.showToast(message, 'success' | 'error')
 * Markup et styles : public/css/ph-toast.css. Le texte est inséré avec textContent (jamais interprété comme du HTML).
 */
(function () {
  'use strict';
  var timer = null;
  window.showToast = function showToast(msg, type) {
    var t = document.getElementById('toast'), m = document.getElementById('toastMsg');
    if (!t || !m) { return; }
    m.textContent = String(msg == null ? '' : msg);
    t.classList.remove('success', 'error');
    t.classList.add(type === 'error' ? 'error' : 'success', 'show');
    clearTimeout(timer);
    timer = setTimeout(function () { t.classList.remove('show'); }, 3500);
  };
})();
