/* Carrousel de l'accueil : boutons précédent/suivant, points, défilement automatique avec bouton Pause (arrêté aussi au survol et au focus ;
   jamais lancé si l'utilisateur demande moins d'animations). Sans ce script, la bande reste défilante au doigt ou à la molette. */
(function () {
  'use strict';
  var root = document.querySelector('[data-carousel]');
  if (!root) { return; }
  var track = root.querySelector('.hc-track');
  var ctrl = root.querySelector('.hc-controls');
  var n = track ? track.children.length : 0;
  if (!track || !ctrl || n < 2) { return; }
  ctrl.hidden = false;
  var dotsBox = ctrl.querySelector('[data-hc-dots]');
  var play = ctrl.querySelector('[data-hc-play]');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var auto = !reduce, timer = null, hover = false, idx = 0, dots = [];
  function mark() { dots.forEach(function (d, k) { d.setAttribute('aria-current', k === idx ? 'true' : 'false'); }); }
  function go(k) { idx = (k + n) % n; track.scrollTo({ left: idx * track.clientWidth }); mark(); }
  function sync() {
    play.querySelector('span').textContent = auto ? 'Pause' : 'Lecture';
    play.setAttribute('aria-label', auto ? 'Mettre en pause le défilement automatique' : 'Reprendre le défilement automatique');
    track.setAttribute('aria-live', auto ? 'off' : 'polite');
    if (timer) { clearInterval(timer); timer = null; }
    if (auto && !hover) { timer = setInterval(function () { go(idx + 1); }, 6000); }
  }
  for (var i = 0; i < n; i++) {
    (function (k) {
      var d = document.createElement('button');
      d.type = 'button'; d.className = 'hc-dot'; d.setAttribute('aria-label', 'Image ' + (k + 1) + ' sur ' + n);
      d.addEventListener('click', function () { auto = false; sync(); go(k); });
      dotsBox.appendChild(d); dots.push(d);
    })(i);
  }
  track.addEventListener('scroll', function () { idx = Math.round(track.scrollLeft / track.clientWidth); mark(); });
  ctrl.querySelector('[data-hc-prev]').addEventListener('click', function () { go(idx - 1); });
  ctrl.querySelector('[data-hc-next]').addEventListener('click', function () { go(idx + 1); });
  play.addEventListener('click', function () { auto = !auto; sync(); });
  root.addEventListener('mouseenter', function () { hover = true; sync(); });
  root.addEventListener('mouseleave', function () { hover = false; sync(); });
  root.addEventListener('focusin', function () { hover = true; sync(); });
  root.addEventListener('focusout', function () { hover = false; sync(); });
  mark(); sync();
})();
