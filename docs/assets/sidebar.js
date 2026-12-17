/**
 * AnvilDoc — Shared docs behavior
 * Used by every documentation page.
 */
(function () {
  'use strict';

  // ─── Active sidebar link ───
  function markActive() {
    var current = (location.pathname.split('/').pop() || 'index.html').split('#')[0];
    document.querySelectorAll('.nav-link[href]').forEach(function (link) {
      var href = link.getAttribute('href').split('#')[0];
      if (href && href === current) link.classList.add('active');
    });
  }

  // ─── Copy buttons ───
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('.copy-btn');
    if (!btn) return;
    var code = btn.parentElement && btn.parentElement.querySelector('code');
    if (!code) return;

    navigator.clipboard.writeText(code.innerText).then(function () {
      var original = btn.textContent;
      btn.textContent = '✓ Copied';
      btn.classList.add('copied');
      setTimeout(function () {
        btn.textContent = original;
        btn.classList.remove('copied');
      }, 1500);
    });
  });

  document.addEventListener('DOMContentLoaded', function () {
    markActive();
    if (window.hljs) hljs.highlightAll();
  });
})();