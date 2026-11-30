(function ($) {
    'use strict';

    $(function () {
        const { notify, openModal, closeModal } = window.Parqueo;
        const $page = $('#app[data-demo]');
        if (!$page.length) return;

        function fillReceipt($content, values) {
            $content.find('.receipt-line').each(function () {
                const label = $(this).find('span').first().text().trim();
                if (values[label] !== undefined) $(this).find('strong').text(values[label]);
            });
        }

        function vehiclePreview($button, kind) {
            const $cells = $button.closest('tr').children('td');
            const $content = openModal(kind);
            if (!$content || !$cells.length) return;
            const plate = $cells.eq(0).text().trim();
            fillReceipt($content, {
                Placa: plate, Ticket: $cells.eq(3).text().trim(),
                Entrada: $cells.eq(2).text().trim(), Ubicación: $cells.eq(1).text().trim(),
            });
            if (kind === 'ticket') $content.find('.modal-body h2').text(plate);
        }

        $(document).on('click.demo', '#app button, #modal button', function () {
            const $button = $(this);
            const data = $button.data();

            if (data.action === 'barrier' || data.barrier) openModal('barrier');
            if (['cash-close', 'new-floor', 'fiscal', 'lost'].includes(data.action)) openModal(data.action);
            if (data.action === 'cash-open') notify('Apertura de caja de demostración. No se guarda.');
            if (data.action === 'export') notify('Exportación de ejemplo. No hay operaciones reales registradas.');
            if (data.charge) vehiclePreview($button, 'charge');
            if (data.ticket) vehiclePreview($button, 'ticket');

            if (data.invoice !== undefined) {
                const $content = openModal('invoice');
                const $cells = $button.closest('tr').children('td');
                if ($content) {
                    $content.find('.modal-body h2').text($cells.eq(0).text().trim());
                    fillReceipt($content, {
                        Cliente: $cells.eq(1).text().trim(), Placa: $cells.eq(2).text().trim(),
                        'Método de pago': $cells.eq(4).text().trim(),
                    });
                    $content.find('.receipt-total span:last-child').text($cells.eq(5).text().trim());
                }
            }

            if (data.user !== undefined || data.action === 'new-user') {
                const $content = openModal('user');
                if (!$content) return;
                const $cells = $button.closest('tr').children('td');
                $content.find('.modal-header h2').text($cells.length ? 'Editar usuario' : 'Nuevo usuario');
                $content.find('[name="name"]').val($cells.length ? $cells.eq(0).text().trim() : '');
                $content.find('[name="email"]').val($cells.length ? $cells.eq(1).text().trim() : '');
                if ($cells.length) {
                    $content.find('[name="role"]').val($cells.eq(2).text().trim()).trigger('change');
                    $content.find('[name="status"]').val($cells.eq(3).text().trim()).trigger('change');
                }
            }

            if (data.rate !== undefined) {
                const $content = openModal('rate');
                const $card = $button.closest('.module-card');
                if ($content) {
                    $content.find('label').text($card.find('h3').text() + ' · Importe en USD');
                    $content.find('input').val($card.find('.price').text().replace(/[^0-9,]/g, '').replace(',', '.'));
                }
            }

            if (data.role) {
                const $content = openModal('role');
                if ($content) {
                    $content.find('.modal-header h2').text('Permisos · ' + data.role);
                    $content.find('[type="checkbox"]').each(function (index) {
                        $(this).prop('checked', data.role === 'Administrador' || index < (data.role === 'Supervisor' ? 6 : 3));
                    });
                }
            }

            if (data.space) {
                $page.find('[data-space]').removeClass('selected');
                $button.addClass('selected');
                const floor = $page.find('.floor-tab.active').data('floor') || 1;
                $page.find('.assignment strong').text('Piso ' + floor + ' · Lugar ' + String(data.space).padStart(2, '0'));
                notify('Lugar seleccionado en la demostración.');
            }

            if (data.floor) {
                $page.find('[data-floor]').removeClass('active');
                $button.addClass('active');
                $('#entry-floor').val(String(data.floor)).trigger('change.select2');
                notify('Piso ' + data.floor + ' · Plano ilustrativo de demostración.');
            }

            if (data.type) {
                $page.find('[data-type]').removeClass('active');
                $button.addClass('active');
                $('#rate option:first').text({
                    'Automóvil': 'Automóvil · $ 1,50 / h', Moto: 'Moto · $ 0,75 / h',
                    Propietario: 'Abono mensual', Personal: 'Personal · Sin cargo',
                }[data.type]);
                $('#rate').trigger('change.select2');
            }
        });

        $page.on('input.demo', '#vehicle-search', function () {
            const $table = $page.find('table[data-datatable]:has(tbody)').first();
            if ($table.length && $.fn.dataTable.isDataTable($table[0])) {
                $table.DataTable().search($(this).val()).draw();
            }
        }).on('change.demo', '#entry-floor', function () {
            $page.find('[data-floor="' + $(this).val() + '"]').trigger('click');
        });

        $(document).on('submit.demo', '#app form, #modal form', function (event) {
            event.preventDefault();
            const $form = $(this);

            if ($form.is('#barrier-form')) {
                $('#demo-arm').addClass('open');
                $form.find(':submit').prop('disabled', true);
                notify('Apertura visual de demostración.');
                return;
            }
            if ($form.is('#entry-form')) {
                const $content = openModal('ticket');
                if ($content) {
                    $content.find('.modal-body h2').text($form.find('[name="plate"]').val().trim().toUpperCase());
                    fillReceipt($content, {
                        Entrada: new Date().toLocaleTimeString('es-VE'),
                        Ubicación: $page.find('.assignment strong').text(),
                        Vehículo: $page.find('[data-type].active').data('type') || 'Automóvil',
                    });
                }
                return;
            }
            if ($form.is('#lost-form')) {
                const plate = $form.find('[name="plate"]').val().trim().toUpperCase();
                const $table = $page.find('table[data-datatable]:has(tbody)').first();
                const $rows = $.fn.dataTable.isDataTable($table[0]) ? $($table.DataTable().rows().nodes()) : $table.find('tbody tr');
                const $row = $rows.filter(function () { return $(this).children('td').first().text().trim() === plate; }).first();
                if ($row.length) vehiclePreview($row.find('[data-charge]'), 'charge');
                else notify('No se encontró esa placa en los datos de muestra.');
                return;
            }
            closeModal();
            notify('Demostración revisada. No se guardaron operaciones ni cambios.');
        });
    });
})(jQuery);

