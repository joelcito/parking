(function ($) {
    'use strict';

    $(function () {
        const $form = $('#login-form');
        const $password = $('#login-password');

        $('#toggle-password').on('click', function () {
            const show = $password.attr('type') === 'password';
            $password.attr('type', show ? 'text' : 'password');
            $(this).text(show ? 'Ocultar' : 'Ver').attr({
                'aria-label': show ? 'Ocultar contraseña' : 'Mostrar contraseña',
                'aria-pressed': String(show),
            });
        });

        $('#fill-demo').on('click', function () {
            $('#login-user').val('admin');
            $password.val('demo123');
            $form.find(':submit').trigger('focus');
        });

        $form.on('submit', function (event) {
            event.preventDefault();
            if ($form.data('pending')) return;
            $form.data('pending', true);
            const $button = $form.find(':submit').prop('disabled', true);
            $('#login-error').prop('hidden', true);

            window.Parqueo.request({ url: $form.attr('action'), method: 'POST', data: $form.serialize() })
                .done(function () { window.location.assign($form.data('redirect')); })
                .fail(function (xhr) {
                    const message = xhr.status === 419
                        ? 'La página expiró. Recárgala e intenta nuevamente.'
                        : xhr.status === 422 || xhr.status === 429
                            ? 'No se pudo iniciar sesión. Verifica tus datos o espera un momento si realizaste varios intentos.'
                            : 'No se pudo conectar. Intenta nuevamente.';
                    $('#login-error').text(message).prop('hidden', false);
                    $password.trigger('focus');
                })
                .always(function () {
                    $form.data('pending', false);
                    $button.prop('disabled', false);
                });
        });
    });
})(jQuery);
