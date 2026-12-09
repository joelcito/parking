(function ($) {
    'use strict';

    window.ParqueoDataTables = {
        init: function (selector, options = {}) {
            const defaults = {
                pageLength: 10,
                lengthMenu: [5, 10, 25, 50, 100],
                paging: true,
                searching: true,
                ordering: true,
                info: true,
                autoWidth: false,
                responsive: true,
                language: {
                    lengthMenu: '_MENU_',
                    info: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                    infoEmpty: 'Mostrando 0 a 0 de 0 registros',
                    infoFiltered: '(filtrado de _MAX_ registros)',
                    zeroRecords: 'No se encontraron registros',
                    emptyTable: 'No hay registros disponibles',
                    search: 'Buscar:',
                    paginate: {
                        previous: 'Anterior',
                        next: 'Siguiente'
                    }
                }
            };

            return $(selector).DataTable(
                $.extend(true, {}, defaults, options)
            );
        }
    };
})(jQuery);
