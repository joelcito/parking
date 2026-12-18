(function ($) {
    'use strict';

    const $modal = $('#modal');
    const $content = $('#modal-content');
    let returnFocus = null;

    $.ajaxSetup({ headers: { Accept: 'application/json' } });
    $.ajaxPrefilter(function (options, original, xhr) {
        if (!options.crossDomain) {
            xhr.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content') || '');
        }
    });

    function notify(message, icon = 'info') {
        return Swal.fire({
            toast: true,
            position: 'top-end',
            icon: icon,
            titleText: message,
            showConfirmButton: false,
            timer: 4000,
            timerProgressBar: true,
           // returnFocus: false,
        });
    }

    function initWidgets(context) {
        const $context = $(context || document);
        $context.find('select.js-select2').each(function () {
            const $select = $(this);
            if ($select.hasClass('select2-hidden-accessible')) return;
            const $dropdownParent = $select.closest('#charge-form').length
                ? $select.closest('.modal-dialog')
                : $select.closest('.modal');
            $select.select2({
                language: 'es',
                width: '100%',
                dropdownParent: $dropdownParent.length ? $dropdownParent : $(document.body),
                minimumResultsForSearch: 6,
            });

            if ($select.closest('#charge-form').length) {
                const dropdown = $select.data('select2').dropdown;
                dropdown._positionDropdown = function () {
                    const field = this.$container[0].getBoundingClientRect();
                    const parent = this.$dropdownContainer.offsetParent()[0];
                    const bounds = parent.getBoundingClientRect();

                    this.$dropdown.removeClass('select2-dropdown--above').addClass('select2-dropdown--below');
                    this.$container.removeClass('select2-container--above').addClass('select2-container--below');
                    this.$dropdownContainer.css({
                        top: field.bottom - bounds.top + parent.scrollTop - parent.clientTop,
                        left: field.left - bounds.left + parent.scrollLeft - parent.clientLeft,
                    });
                };
            }
        });

        $context.find('table[data-datatable]:has(tbody)').each(function () {
            if ($.fn.dataTable.isDataTable(this)) return;
            const $table = $(this);
            $table.find('tbody tr:has(td[colspan])').remove();
            const actions = [];
            $table.find('thead th').each(function (index) {
                if ($(this).text().trim() === 'ACCIÓN') actions.push(index);
            });
            const $search = $table.closest('.card').find('#vehicle-search');
            $table.DataTable({
                order: [],
                pageLength: 10,
                scrollX: true,
                autoWidth: false,
                columnDefs: actions.length ? [{ targets: actions, orderable: false, searchable: false }] : [],
                layout: { topEnd: $search.length ? null : 'search' },
                language: {
                    emptyTable: 'No hay registros para mostrar.',
                    zeroRecords: 'No se encontraron coincidencias.',
                    search: 'Buscar:',
                    lengthMenu: 'Mostrar _MENU_ registros',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    infoEmpty: 'Sin registros',
                    infoFiltered: '(filtrados de _MAX_ registros)',
                    paginate: { first: 'Primera', last: 'Última', next: 'Siguiente', previous: 'Anterior' },
                },
            });
            $table.closest('.card').children('.table-footer').remove();
        });
    }

    function openModal(name) {
        const $template = $('#demo-' + name);
        if (!$template.length) {
            notify('Vista de demostración. Esta acción no guarda operaciones.');
            return null;
        }
        returnFocus = document.activeElement;
        $content.find('.select2-hidden-accessible').select2('destroy');
        $content.html($template.html());
        $content.find('.modal-header h2').attr('id', 'modal-title');
        $modal.modal('show');
        initWidgets($content);
        return $content;
    }

    function closeModal() { $modal.modal('hide'); }

    function request(options) { return $.ajax($.extend({ dataType: 'json' }, options)); }

    function updateClock() {
        $('#clock').text(new Date().toLocaleString('es-VE', {
            day: 'numeric', month: 'short', year: 'numeric',
            hour: '2-digit', minute: '2-digit', hour12: false,
        }));
    }

    $(document).on('click.parqueo', '[data-action]', function () {
        const action = $(this).data('action');
        if (action === 'close') closeModal();
        if (action === 'print') window.print();
        if (action === 'history') window.location.assign($('#app').data('history-url'));
    });

    $modal.on('shown.bs.modal', function () {
        $content.find('input:visible:not([type="hidden"]), button:visible').first().trigger('focus');
    }).on('hidden.bs.modal', function () {
        $content.find('.select2-hidden-accessible').select2('destroy');
        $content.empty();
        if (returnFocus && $.contains(document, returnFocus)) $(returnFocus).trigger('focus');
    });

    $(document).on('submit.parqueo', '[data-logout]', function (event) {
        event.preventDefault();
        const $form = $(this);
        const $button = $form.find(':submit').prop('disabled', true);
        request({ url: $form.attr('action'), method: 'POST', data: $form.serialize() })
            .done(function () { window.location.assign($form.data('redirect')); })
            .fail(function (xhr) {
                if (xhr.status === 401 || xhr.status === 419) window.location.assign($form.data('redirect'));
                else notify('No se pudo cerrar la sesión. Intenta nuevamente.');
            })
            .always(function () { $button.prop('disabled', false); });
    });

    window.Parqueo = { notify, openModal, closeModal, initWidgets, request };

    $(function () {
        initWidgets(document);
        updateClock();
        setInterval(updateClock, 30000);
    });
})(jQuery);


