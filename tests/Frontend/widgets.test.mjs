import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM, VirtualConsole } from 'jsdom';

const files = [
    'plugins/jquery/jquery.min.js',
    'plugins/bootstrap/bootstrap.bundle.min.js',
    'plugins/datatables/dataTables.min.js',
    'plugins/select2/select2.full.min.js',
    'plugins/select2/i18n/es.js',
    'plugins/sweetalert2/sweetalert2.min.js',
    'parqueo/js/app.js',
    'parqueo/js/demo.js',
    'parqueo/js/login.js',
];

async function browser({ demo = true, empty = false } = {}) {
    const rows = empty ? '<tr><td colspan="2">Sin registros</td></tr>' : Array.from({ length: 12 }, (_, i) =>
        '<tr><td>Vehículo ' + i + '</td><td><button data-action="barrier">Abrir</button></td></tr>').join('');
    const html = '<!DOCTYPE html><html><head><meta name="csrf-token" content="csrf-test"></head><body>' +
        '<main id="app" ' + (demo ? 'data-demo' : '') + '><div class="card">' +
        '<input id="vehicle-search"><table data-datatable><thead><tr><th>Nombre</th><th>ACCIÓN</th></tr></thead><tbody>' +
        rows + '</tbody></table><div class="table-footer">Viejo pie</div></div>' +
        '<select class="js-select2"><option>Uno</option><option>Dos</option></select><form id="future-form"><input name="name"></form></main>' +
        '<div id="toast"></div><div id="clock"></div>' +
        '<div id="modal" class="modal" tabindex="-1"><div class="modal-dialog"><div id="modal-content" class="modal-content"></div></div></div>' +
        '<template id="demo-barrier"><div class="modal-header"><h2>Barrera</h2></div><div class="modal-body">' +
        '<select class="js-select2"><option>Ingreso</option></select><div id="demo-arm"></div>' +
        '<form id="barrier-form"><button type="submit">Abrir</button></form><button data-action="close">Cerrar</button></div></template>' +
        '<form id="login-form" action="/login" data-redirect="/home">' +
        '<input id="login-user" name="username"><input id="login-password" name="password" type="password">' +
        '<button id="toggle-password" type="button">Ver</button><button type="submit">Ingresar</button>' +
        '<p id="login-error" hidden></p></form><button id="fill-demo">Completar</button>' +
        '<form data-logout action="/logout" data-redirect="/login"><button type="submit">Salir</button></form></body></html>';
    const errors = [];
    const virtualConsole = new VirtualConsole();
    virtualConsole.on('jsdomError', error => errors.push(error.message));
    const dom = new JSDOM(html, { url: 'http://parking.test/', runScripts: 'outside-only', pretendToBeVisual: true, virtualConsole });
    dom.window.matchMedia = query => ({ matches: false, media: query, addEventListener() {}, removeEventListener() {} });
    dom.window.scrollTo = () => {};
    dom.window.alert = message => errors.push(message);
    for (const file of files) dom.window.eval(readFileSync('public/assets/' + file, 'utf8'));
    await new Promise(resolve => setTimeout(resolve, 30));
    assert.deepEqual(errors, []);
    return { dom, $: dom.window.jQuery, errors };
}

test('local plugins initialise, tables paginate/search and Select2 works', async () => {
    const { dom, $ } = await browser();
    try {
        const table = $('table[data-datatable]:has(tbody)').DataTable();
        assert.equal(table.rows().count(), 12);
        assert.equal(table.page.info().pages, 2);
        $('#vehicle-search').val('Vehículo 11').trigger('input');
        assert.equal(table.rows({ search: 'applied' }).count(), 1);
        assert.equal($('select.js-select2').first().hasClass('select2-hidden-accessible'), true);
        assert.equal($('.table-footer').length, 0);
        dom.window.Parqueo.initWidgets(dom.window.document);
        assert.equal($('.dt-container').length, 1);
    } finally { dom.window.close(); }
});

test('empty demo tables initialise without a colspan warning', async () => {
    const { dom, $ } = await browser({ empty: true });
    try {
        assert.equal($('table[data-datatable]:has(tbody)').DataTable().rows().count(), 0);
        assert.match($('.dt-empty').text(), /No hay registros/);
    } finally { dom.window.close(); }
});

test('jQuery modal opens, initialises Select2 inside it, closes and reopens cleanly', async () => {
    const { dom, $ } = await browser();
    try {
        $('#app [data-action="barrier"]').first().trigger('click');
        assert.equal($('#modal').hasClass('show'), true);
        assert.equal($('#modal .select2-container').length, 1);
        assert.equal($('#modal select').data('select2').options.get('dropdownParent')[0], $('#modal')[0]);
        $('#barrier-form').trigger('submit');
        assert.equal($('#demo-arm').hasClass('open'), true);
        $('#modal [data-action="close"]').trigger('click');
        assert.equal($('#modal').hasClass('show'), false);
        dom.window.Parqueo.openModal('barrier');
        assert.equal($('#modal .select2-container').length, 1);
    } finally { dom.window.close(); }
});

test('charge Select2 stays directly below its field when the modal is scrolled', async () => {
    const { dom, $ } = await browser();
    try {
        $('body').append('<template id="demo-charge"><div class="modal-header"><h2>Cobro</h2></div><div class="modal-body"><form id="charge-form"><select id="payment" class="js-select2"><option value="1">Efectivo</option><option value="7">Transferencia</option></select></form></div></template>');
        dom.window.Parqueo.openModal('charge');
        const select = $('#payment').data('select2');
        const parent = $('#modal .modal-dialog')[0];
        parent.getBoundingClientRect = () => ({ top: -250, left: 80 });
        select.$container[0].getBoundingClientRect = () => ({ bottom: 540, left: 400 });
        select.dropdown.$dropdownContainer.offsetParent = () => $(parent);
        select.dropdown.$dropdown.addClass('select2-dropdown--above');
        select.dropdown._positionDropdown();
        assert.equal(select.dropdown.$dropdownContainer[0].style.top, '790px');
        assert.equal(select.dropdown.$dropdownContainer[0].style.left, '320px');
        assert.equal(select.dropdown.$dropdown.hasClass('select2-dropdown--below'), true);
        assert.equal(select.dropdown.$dropdown.hasClass('select2-dropdown--above'), false);
        parent.getBoundingClientRect = () => ({ top: -400, left: 80 });
        select.$container[0].getBoundingClientRect = () => ({ bottom: 390, left: 400 });
        select.dropdown._positionDropdown();
        assert.equal(select.dropdown.$dropdownContainer[0].style.top, '790px');
    } finally { dom.window.close(); }
});

async function chargeBrowser(offlineConfigurado = false, importes = {}, clienteAnterior = null) {
    const context = await browser({ demo: false });
    const { dom, $ } = context;
    const confirmation = $.Deferred();
    const printWindow = { closed: false, opener: null, document: { title: '', body: {} }, location: { replace(url) { this.url = url; } }, close() { this.closed = true; } };
    const opens = [];
    dom.window.open = (...args) => { opens.push(args); return printWindow; };
    dom.window.Parqueo.notify = () => {};
    const listado = readFileSync('resources/views/cobros/listado.blade.php', 'utf8');
    $('#app').append(listado.match(/<div class="table-wrap">[\s\S]*?<\/div>/)[0]);
    $('body').append(readFileSync('resources/views/cobros/components/modal-charge.blade.php', 'utf8'));
    dom.window.Parqueo.request = options => {
        if (options.url.endsWith('/confirmar')) {
            context.submitted = options.data;
            return confirmation.promise();
        }
        if (options.url.endsWith('/calcular')) return $.Deferred().resolve({ success: true, data: {
            minutos_estancia: 60, subtotal: 100, descuento: 0, multa: 0, monto_total: 100, iva: 0,
            ...importes,
            facturacion: { clienteAnterior, offlineConfigurado, cuis: 'CUIS', tipoDocumento: [{ tipo_clasificador: 1, descripcion: 'CI' }], tipoMetodoPago: [{ tipo_clasificador: 1, descripcion: 'EFECTIVO' }], tipoMonedas: [{ tipo_clasificador: 1, descripcion: 'BOLIVIANO' }], cufdsOffline: [] }
        } }).promise();
        return $.Deferred().resolve({ recepciones: [{ id: 1, estado: 'activo', categoria_parqueo: 'cliente', placa: 'ABC123', numero_ticket: 1, fecha_hora_ingreso: '17/12/2026 08:00' }] }).promise();
    };
    dom.window.eval(readFileSync('public/assets/parqueo/js/cobros.js', 'utf8'));
    await new Promise(resolve => setTimeout(resolve, 30));
    $('[data-charge="1"]').trigger('click');
    if (!clienteAnterior) {
        $('#charge-document-type').val('1').trigger('change');
        $('#tax-id').val('12345');
        $('#client').val('Flores');
    }
    return Object.assign(context, { confirmation, printWindow, opens });
}

test('returning vehicle suggests editable billing details and requires a fresh email', async () => {
    const context = await chargeBrowser(false, {}, { tipo_documento: 1, nit_cliente: '777', complemento: 'A5', razon_social_cliente: 'Cliente anterior' });
    const { dom, $ } = context;
    try {
        assert.equal($('#tax-id').val(), '777');
        assert.equal($('#client').val(), 'Cliente anterior');
        assert.equal($('#charge-complement').val(), 'A5');
        assert.equal($('#charge-email').val(), '');
        $('#client').val('Cliente nuevo');
        $('#charge-email').val('cliente@example.test');
        $('#charge-ticket-lost').trigger('change');
        $('#charge-form').trigger('submit');
        assert.equal(context.submitted.razon_social_cliente, 'Cliente nuevo');
        assert.equal(context.submitted.correo_cliente, 'cliente@example.test');
    } finally { dom.window.close(); }
});

test('lost ticket displays only the configured replacement charge', async () => {
    const { dom, $ } = await chargeBrowser(false, { ticket_perdido: true, subtotal: 0, multa: 50, monto_total: 50, precio_neto: 44.25, iva: 5.75 });
    try {
        assert.equal($('#charge-concept').text(), 'Multa por ticket extraviado');
        assert.match($('#charge-total').text(), /50[,.]00/);
        assert.match($('#charge-net').text(), /44[,.]25/);
        assert.match($('#charge-iva').text(), /5[,.]75/);
        assert.equal($('#charge-discount-display, #charge-surcharge').length, 0);
    } finally { dom.window.close(); }
});

test('within tolerance the modal offers a free exit and hides invoice and payment controls', async () => {
    const { dom, $ } = await chargeBrowser(false, { subtotal: 0, monto_total: 0, puede_salir_sin_cobro: true, minutos_tolerancia: 6 });
    try {
        assert.equal($('#charge-submit-button').prop('hidden'), true);
        assert.equal($('#charge-exit-tolerance').prop('hidden'), false);
        assert.equal($('#charge-fiscal-fields').css('display'), 'none');
        assert.equal($('#payment').closest('.charge-billing-field').css('display'), 'none');
        assert.match($('#datos-coneccion').text(), /6 min/);
    } finally { dom.window.close(); }
});

test('V3 submits the recalculated total without a pilot checkbox', async () => {
    const { dom, $, opens } = await chargeBrowser(false, { subtotal: 7, monto_total: 6.99, precio_neto: 6.19, iva_incluido: 0.80, iva: 0.80 });
    try {
        assert.equal($('#charge-emission-warning, #charge-pilot-confirm').length, 0);
        assert.match($('#charge-total').text(), /6[,.]99/);
        assert.match($('#charge-net').text(), /6[,.]19/);
        assert.match($('#charge-iva').text(), /0[,.]80/);
        $('#charge-form').trigger('submit');
        assert.equal(opens.length, 1);
    } finally { dom.window.close(); }
});

test('V3 splits the five boliviano tariff into net and recalculated VAT', async () => {
    const { dom, $, opens } = await chargeBrowser(false, { subtotal: 5, monto_total: 4.99, precio_neto: 4.42, iva_incluido: 0.57, iva: 0.57 });
    try {
        assert.match($('#charge-net').text(), /4[,.]42/);
        assert.match($('#charge-iva').text(), /0[,.]57/);
        assert.match($('#charge-total').text(), /4[,.]99/);
        $('#charge-form').trigger('submit');
        assert.equal(opens.length, 1);
    } finally { dom.window.close(); }
});

test('V3 shows the net price and included VAT without increasing the parking charge', async () => {
    for (const offline of [false, true]) {
        const { dom, $ } = await chargeBrowser(offline, { subtotal: 30, monto_total: 30, precio_neto: 26.55, iva: 3.45 });
        try {
            assert.match($('#charge-net').text(), /26[,.]55/);
            assert.match($('#charge-iva').text(), /3[,.]45/);
            assert.equal($('#charge-fiscal-summary').length, 0);
            assert.equal($('#charge-rounding-line').length, 0);
            assert.match($('#charge-total').text(), /30[,.]00/);
        } finally { dom.window.close(); }
    }
});

test('configured offline mode keeps the charge ready without manual CUFD or date entry', async () => {
    const { dom, $, opens } = await chargeBrowser(true);
    try {
        assert.equal($('#charge-emission').val(), 'offline');
        assert.equal($('#charge-emission').prop('disabled'), true);
        assert.equal($('#charge-offline-section').prop('disabled'), true);
        assert.match($('#datos-coneccion').text(), /Fuera de línea/);
        $('#charge-form').trigger('submit');
        assert.equal(opens.length, 1);
    } finally { dom.window.close(); }
});

test('successful charge opens a separate window before AJAX and loads the roll invoice on confirmation', async () => {
    const { dom, $, confirmation, printWindow, opens } = await chargeBrowser();
    try {
        $('#charge-form').trigger('submit');
        assert.equal(opens.length, 1);
        assert.equal(opens[0][0], 'about:blank');
        assert.equal(printWindow.location.url, undefined);
        confirmation.resolve({ success: true, data: { impresion_rollo: '/parqueo/facturas/10/imprimir/rollo' } });
        assert.equal(printWindow.location.url, '/parqueo/facturas/10/imprimir/rollo');
        assert.equal(printWindow.closed, false);
    } finally { dom.window.close(); }
});

test('failed charge closes the temporary print window without displaying an invoice', async () => {
    const { dom, $, confirmation, printWindow } = await chargeBrowser();
    try {
        $('#charge-form').trigger('submit');
        confirmation.reject({ responseJSON: { message: 'SIAT no disponible' } });
        assert.equal(printWindow.closed, true);
        assert.equal(printWindow.location.url, undefined);
    } finally { dom.window.close(); }
});

test('invoice cancellation requests a synced reason and refreshes the row after confirmation', async () => {
    const { dom, $ } = await browser({ demo: false });
    try {
        $('#app').append('<input id="invoice-search" value=""><select id="invoice-per-page"><option>5</option></select><table id="invoices-table" data-motivos-url="/motivos"><tbody id="invoices-tbody"></tbody></table><div id="invoice-pagination"></div>');
        const posts = [];
        let cancelled = false;
        dom.window.Parqueo.notify = () => {};
        dom.window.Parqueo.request = options => {
            if (options.url === '/motivos') return $.Deferred().resolve({ motivos: [{ tipo_clasificador: 1, descripcion: 'Factura mal emitida' }] }).promise();
            if (options.method === 'POST') {
                posts.push(options);
                cancelled = true;
                return $.Deferred().resolve({ success: true, message: 'Anulada' }).promise();
            }
            return $.Deferred().resolve({ facturas: [{ id: 1, numero: '1', estado: cancelled ? 'Anulada' : 'Pagada', anular_url: cancelled ? null : '/anular', revertir_url: cancelled ? '/revertir' : null }], paginacion: { ultima_pagina: 1 } }).promise();
        };
        dom.window.Swal.fire = async options => {
            assert.equal(options.input, 'select');
            assert.equal(options.inputOptions['1'], 'Factura mal emitida');
            assert.equal(posts.length, 0);
            const cancelButton = dom.window.document.createElement('button');
            cancelButton.style.display = 'inline-block';
            const reasonInput = dom.window.document.createElement('select');
            dom.window.Swal.getCancelButton = () => cancelButton;
            dom.window.Swal.getInput = () => reasonInput;
            const result = await options.preConfirm('1');
            assert.equal(cancelButton.style.display, 'none');
            assert.equal(reasonInput.disabled, true);
            return { isConfirmed: true, value: result };
        };
        dom.window.eval(readFileSync('public/assets/parqueo/js/facturas.js', 'utf8'));
        await new Promise(resolve => setTimeout(resolve, 30));
        $('[data-anular-factura]').trigger('click');
        await new Promise(resolve => setTimeout(resolve, 30));
        assert.equal(posts.length, 1);
        assert.equal(posts[0].data.motivo, '1');
        assert.equal($('[data-anular-factura]').length, 0);
        assert.equal($('[data-revertir-factura]').length, 1);
    } finally { dom.window.close(); }
});

test('invoice reversal does not send a request when the user cancels the confirmation', async () => {
    const { dom, $ } = await browser({ demo: false });
    try {
        $('#app').append('<input id="invoice-search" value=""><select id="invoice-per-page"><option>5</option></select><table id="invoices-table"><tbody id="invoices-tbody"></tbody></table><div id="invoice-pagination"></div>');
        dom.window.Parqueo.request = options => {
            assert.notEqual(options.method, 'POST');
            return $.Deferred().resolve({ facturas: [{ id: 1, numero: '1', estado: 'Anulada', revertir_url: '/revertir' }], paginacion: { ultima_pagina: 1 } }).promise();
        };
        dom.window.Swal.fire = async options => {
            assert.equal(options.confirmButtonText, 'Sí, revertir anulación');
            return { isConfirmed: false };
        };
        dom.window.eval(readFileSync('public/assets/parqueo/js/facturas.js', 'utf8'));
        await new Promise(resolve => setTimeout(resolve, 30));
        $('[data-revertir-factura]').trigger('click');
        await new Promise(resolve => setTimeout(resolve, 30));
        assert.equal($('[data-revertir-factura]').prop('disabled'), false);
    } finally { dom.window.close(); }
});

test('jQuery AJAX login sends CSRF, handles validation, and keeps password controls', async () => {
    const { dom, $ } = await browser();
    try {
        const requests = [];
        $.ajaxTransport('+*', options => ({
            send(headers, complete) {
                requests.push({ options, headers });
                complete(422, 'Unprocessable Entity', { text: '{"errors":{"username":["Inválido"]}}' }, 'Content-Type: application/json');
            },
            abort() {},
        }));
        $('#fill-demo').trigger('click');
        assert.equal($('#login-user').val(), 'admin');
        $('#toggle-password').trigger('click');
        assert.equal($('#login-password').attr('type'), 'text');
        $('#login-form').trigger('submit');
        assert.equal(requests.length, 1);
        assert.equal(requests[0].headers['X-CSRF-TOKEN'], 'csrf-test');
        assert.match(requests[0].options.data, /username=admin/);
        assert.equal(requests[0].options.type, 'POST');
        assert.equal($('#login-error').prop('hidden'), false);
        assert.equal($('#login-form :submit').prop('disabled'), false);
    } finally { dom.window.close(); }
});

test('logout uses AJAX and demo handlers leave future forms alone', async () => {
    const { dom, $ } = await browser({ demo: false });
    try {
        let calls = 0;
        $.ajaxTransport('+*', () => ({
            send(headers, complete) { calls++; complete(500, 'Error', { text: '{}' }, 'Content-Type: application/json'); },
            abort() {},
        }));
        $('[data-logout]').trigger('submit');
        await new Promise(resolve => setTimeout(resolve, 20));
        assert.equal(calls, 1);
        assert.match(dom.window.Swal.getTitle().innerText, /No se pudo cerrar/);
        const event = new dom.window.Event('submit', { bubbles: true, cancelable: true });
        $('#future-form')[0].dispatchEvent(event);
        assert.equal(event.defaultPrevented, false);
    } finally { dom.window.close(); }
});
