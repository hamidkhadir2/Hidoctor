/*
 * HiDoctor – kleine Verbesserungen im Browser.
 * Alles funktioniert auch ohne JavaScript; dieses Skript macht es nur bequemer.
 */
(function () {
  'use strict';

  // Mobiles Menü ein- und ausklappen
  var knopf = document.querySelector('[data-menue-knopf]');
  var navigation = document.getElementById('hauptnavigation');
  if (knopf && navigation) {
    knopf.addEventListener('click', function () {
      var offen = navigation.classList.toggle('offen');
      knopf.setAttribute('aria-expanded', offen ? 'true' : 'false');
    });
  }

  // Rückfrage vor wichtigen Aktionen (z. B. Termin absagen)
  document.querySelectorAll('form[data-rueckfrage]').forEach(function (formular) {
    formular.addEventListener('submit', function (ereignis) {
      if (!window.confirm(formular.getAttribute('data-rueckfrage'))) {
        ereignis.preventDefault();
      }
    });
  });

  // Buchungscode mit einem Klick kopieren
  var code = document.querySelector('[data-buchungscode]');
  if (code && navigator.clipboard) {
    code.setAttribute('title', 'Klicken zum Kopieren');
    code.style.cursor = 'pointer';
    code.addEventListener('click', function () {
      navigator.clipboard.writeText(code.textContent.trim()).then(function () {
        var alt = code.textContent;
        code.textContent = 'Kopiert ✓';
        window.setTimeout(function () { code.textContent = alt; }, 1400);
      });
    });
  }

  // Absende-Knopf nach dem Klicken sperren (keine Doppelbuchung durch Doppelklick)
  document.querySelectorAll('form[data-einmal]').forEach(function (formular) {
    formular.addEventListener('submit', function () {
      var absenden = formular.querySelector('button[type="submit"]');
      if (absenden) {
        absenden.disabled = true;
        absenden.textContent = 'Bitte warten …';
      }
    });
  });
})();
