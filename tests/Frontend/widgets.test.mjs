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
