/**
 * Validação dinâmica no cliente (jQuery) para os formulários marcados com [data-validar].
 * - Mensagens acessíveis: cada erro vive num <span class="erro-campo"> ligado ao campo via aria-describedby.
 * - O resumo de erros (role="alert") recebe o foco; o primeiro campo inválido também.
 * - O servidor volta a validar tudo: este ficheiro é apenas conveniência/usabilidade.
 */
(function ($) {
  'use strict';

  var REGEX_TELEFONE = /^\+?[0-9 ()-]{7,20}$/;

  /** Devolve a mensagem de erro do campo, ou '' se válido. */
  function mensagemErro($campo) {
    var el = $campo[0];
    var valor = $.trim($campo.val() || '');
    var tipo = ($campo.attr('type') || el.tagName).toLowerCase();

    if (tipo === 'checkbox') {
      return el.checked ? '' : 'É necessário aceitar para continuar.';
    }
    if ($campo.prop('required') && valor === '') {
      return 'Este campo é obrigatório.';
    }
    if (valor === '') {
      return '';
    }

    var min = parseInt($campo.attr('minlength'), 10);
    var max = parseInt($campo.attr('maxlength'), 10);
    if (min && valor.length < min) {
      return 'Escreva pelo menos ' + min + ' caracteres (atualmente ' + valor.length + ').';
    }
    if (max && valor.length > max) {
      return 'Máximo de ' + max + ' caracteres.';
    }
    if (tipo === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(valor)) {
      return 'Indique um endereço de e-mail válido (ex.: nome@dominio.ao).';
    }
    if (tipo === 'tel' && !REGEX_TELEFONE.test(valor)) {
      return 'Indique um telefone válido (7 a 20 dígitos, pode incluir + e espaços).';
    }
    if (tipo === 'date') {
      var d = new Date(valor);
      var hoje = new Date();
      if (isNaN(d.getTime()) || d > hoje) {
        return 'Indique uma data válida (não pode ser futura).';
      }
    }
    return '';
  }

  function mostrarErro($campo, mensagem) {
    var id = $campo.attr('id');
    var $erro = $('[data-erro-para="' + id + '"]');
    if (mensagem) {
      $campo.attr({ 'aria-invalid': 'true', 'aria-describedby': 'erro-' + id }).addClass('invalido');
      $erro.text(mensagem);
    } else {
      $campo.removeAttr('aria-invalid').removeAttr('aria-describedby').removeClass('invalido');
      $erro.text('');
    }
  }

  function validarCampo($campo) {
    var msg = mensagemErro($campo);
    mostrarErro($campo, msg);
    return msg === '';
  }

  $('form[data-validar]').each(function () {
    var $form = $(this);
    var $campos = $form.find('input[id], select[id], textarea[id]').not('[type="hidden"]');
    var $resumo = $form.find('[data-resumo]');

    // Feedback imediato ao sair de um campo; limpa o erro enquanto o utilizador corrige
    $campos.on('blur change', function () { validarCampo($(this)); });
    $campos.on('input', function () {
      if ($(this).hasClass('invalido')) { validarCampo($(this)); }
    });

    $form.on('submit', function (ev) {
      var primeiroInvalido = null;
      var total = 0;

      $campos.each(function () {
        if (!validarCampo($(this))) {
          total++;
          if (!primeiroInvalido) { primeiroInvalido = $(this); }
        }
      });

      if (total > 0) {
        ev.preventDefault();
        $resumo.text('Existem ' + total + (total === 1 ? ' campo' : ' campos') + ' por corrigir. Verifique as mensagens junto de cada campo.').prop('hidden', false);
        primeiroInvalido.trigger('focus');   // foco no 1.º campo inválido
      } else {
        $resumo.prop('hidden', true).text('');
        $form.find('button[type="submit"]').prop('disabled', true).text('A enviar…'); // evita duplo clique
      }
    });
  });
})(jQuery);
