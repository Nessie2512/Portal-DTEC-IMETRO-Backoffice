/**
 * Backoffice: pede confirmação antes de ações destrutivas.
 * Qualquer <form data-confirmar="mensagem"> só é submetido se o utilizador confirmar.
 * Também foca o resumo de erros do servidor (se existir) para leitores de ecrã/teclado.
 */
(function () {
  'use strict';

  var formularios = document.querySelectorAll('form[data-confirmar]');
  Array.prototype.forEach.call(formularios, function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirmar'))) {
        ev.preventDefault();
      }
    });
  });

  var resumo = document.getElementById('resumo-erros');
  if (resumo) {
    resumo.focus();
  }
})();
