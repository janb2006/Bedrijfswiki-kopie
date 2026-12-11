/**
 * Tekent de QR-code op tweestapsverificatie.php met de lokale bibliotheek qrcode-generator (assets/js/vendor, MIT).
 * De otpauth-link (met het geheim) verlaat de browser dus niet: geen externe QR-dienst.
 */
(function () {
  'use strict';
  document.querySelectorAll('[data-totp-uri]').forEach(function (el) {
    if (typeof qrcode !== 'function') return;
    var qr = qrcode(0, 'M'); // versie automatisch, foutcorrectie M
    qr.addData(el.getAttribute('data-totp-uri'));
    qr.make();
    el.innerHTML = qr.createSvgTag({ cellSize: 5, margin: 4, scalable: true });
  });

  // Alleen cijfers in het codeveld, met een spatie in het midden zoals de app ze toont
  document.querySelectorAll('.totp-input').forEach(function (input) {
    input.addEventListener('input', function () {
      var digits = input.value.replace(/\D/g, '').slice(0, 6);
      input.value = digits.length > 3 ? digits.slice(0, 3) + ' ' + digits.slice(3) : digits;
    });
  });
})();
