(function (window) {
    'use strict';

//     let CONFIG = {
//     host: 'localhost',
//     port: 8181,
//     ssl: false,
//     impresora: 'KP-IMBO',
//     ancho: '58mm'
    // };

    let CONFIG = {
        host: 'localhost',
        port: 8181,
        ssl: true,
        impresora: 'KP-IMBO',
        ancho: '58mm'
    };

let configuracionCargada = null;

async function cargarConfiguracion() {
    if (!configuracionCargada) {
        configuracionCargada = fetch('/parqueo/configuracion-impresora')
            .then(response => {
                if (!response.ok) {
                    throw new Error('No se pudo cargar la configuración de impresión.');
                }

                return response.json();
            })
            .then(data => {
                CONFIG = data;
                return CONFIG;
            })
            .catch(error => {
                configuracionCargada = null;
                throw error;
            });
    }

    return configuracionCargada;
}

    let conexion = null;

    function escapar(valor) {
        return String(valor ?? '—').replace(/[&<>"']/g, function (caracter) {
            return {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            }[caracter];
        });
    }

//   async function conectar() {
//     if (!window.qz) {
//         throw new Error('No se cargó qz-tray.js.');
//     }

//     if (window.qz.websocket.isActive()) {
//         return true;
//     }

//     // Primero obtenemos la configuración desde Laravel.
//     await cargarConfiguracion();

//     if (!conexion) {
//         conexion = window.qz.websocket.connect({
//             host: CONFIG.host,
//             port: CONFIG.port,
//             usingSecure: CONFIG.ssl,
//             retries: 3,
//             delay: 1
//         })
//         .then(function () {
//             return true;
//         })
//         .catch(function (error) {
//             console.error('Error de conexión con QZ Tray:', error);
//             throw error;
//         })
//         .finally(function () {
//             conexion = null;
//         });
//     }

//     return conexion;
    // }

    async function conectar() {
        if (!window.qz) {
            throw new Error('No se cargó qz-tray.js.');
        }

        if (window.qz.websocket.isActive()) {
            return true;
        }

        // Obtenemos la configuración desde Laravel.
        await cargarConfiguracion();

        const ssl = CONFIG.ssl === true ||
            CONFIG.ssl === 'true' ||
            CONFIG.ssl === 1 ||
            CONFIG.ssl === '1';

        const puerto = Number(CONFIG.port) || (ssl ? 8181 : 8182);

        if (!conexion) {
            conexion = window.qz.websocket.connect({
                host: CONFIG.host || 'localhost',

                port: {
                    secure: [ssl ? puerto : 8181],
                    insecure: [ssl ? 8182 : puerto]
                },

                usingSecure: ssl,
                retries: 3,
                delay: 1
            })
                .then(function () {
                    console.log('QZ Tray conectado correctamente');
                    return true;
                })
                .catch(function (error) {
                    console.error('Error de conexión con QZ Tray:', error);
                    console.error('Detalle:', error.stack);
                    throw error;
                })
                .finally(function () {
                    conexion = null;
                });
        }

        return conexion;
    }

    async function listarImpresoras() {
        await conectar();
        return qz.printers.find();
    }

    async function imprimirHTML(html, nombreImpresora) {
        await cargarConfiguracion();
        await conectar();

        const nombre = nombreImpresora || CONFIG.impresora;
        const impresoras = await qz.printers.find();

        const encontrada = impresoras.find(function (impresora) {
            return impresora.toLowerCase() === nombre.toLowerCase();
        });

        if (!encontrada) {
            throw new Error(
                'La impresora "' + nombre + '" no está instalada o disponible. ' +
                'Impresoras detectadas: ' + impresoras.join(', ')
            );
        }

        const anchoPapel = parseFloat(CONFIG.ancho);
        const altoPapel = 150;

        if (!Number.isFinite(anchoPapel) || anchoPapel <= 4) {
            throw new Error('El ancho de papel configurado no es válido.');
        }

        const configuracion = qz.configs.create(encontrada, {
            copies: 1,
            units: 'mm',

            size: {
                width: anchoPapel,
                height: altoPapel
            },

            margins: 2,
            orientation: 'portrait',
            scaleContent: false
        });

        const documento = `
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <style>
                    @page {
                        size: ${anchoPapel}mm ${altoPapel}mm;
                        margin: 0;
                    }

                    * {
                        box-sizing: border-box;
                    }

                    body {
                        width: 100%;
                        margin: 0;
                        padding: 0;
                        background: white;
                        color: black;
                        font-family: Arial, sans-serif;
                        font-size: 12px;
                        line-height: 1.35;
                    }

                    .ticket {
                        width: 100%;
                        padding: 1mm;
                        color: black;
                    }

                    .ticket-ingreso {
                        text-align: center;
                    }

                    .ticket-ingreso .linea {
                        display: block;
                        margin: 6px 0;
                    }

                    .ticket-ingreso .linea span,
                    .ticket-ingreso .linea strong {
                        display: block;
                        width: 100%;
                        padding: 0;
                        text-align: center;
                    }

                    .aviso-extravio {
                        margin: 10px 0;
                        font-size: 12px;
                        font-weight: bold;
                    }

                    .centrado {
                        text-align: center;
                    }

                    .empresa {
                        font-size: 16px;
                        font-weight: bold;
                    }

                    .placa {
                        font-size: 19px;
                        font-weight: bold;
                        margin: 7px 0;
                    }

                    .linea {
                        display: table;
                        table-layout: fixed;
                        width: 100%;
                        margin: 5px 0;
                    }

                    .linea span,
                    .linea strong {
                        display: table-cell;
                        vertical-align: top;
                        word-wrap: break-word;
                    }

                    .linea span {
                        width: 35%;
                        padding-right: 5px;
                    }

                    .linea strong {
                        text-align: right;
                    }

                    .separador {
                        border-top: 1px dashed black;
                        margin: 8px 0;
                    }

                    .total {
                        font-size: 14px;
                        font-weight: bold;
                    }

                    .pie {
                        text-align: center;
                        margin-top: 12px;
                    }

                    .pequeno {
                        font-size: 10px;
                    }
                </style>
            </head>
            <body>${html}</body>
            </html>
        `;

        return qz.print(configuracion, [{
            type: 'pixel',
            format: 'html',
            flavor: 'plain',
            data: documento,
            options: {
                pageWidth: anchoPapel - 4
            }
        }]);
    }

    function construirIngreso(datos) {
        return `
            <div class="ticket ticket-ingreso">
                <div class="centrado">
                    <div class="empresa">PAR-KING SRL</div>
                    <div>COMPROBANTE DE INGRESO</div>
                    <div class="placa">${escapar(datos.placa)}</div>
                </div>

                <div class="separador"></div>

                <div class="linea">
                    <span>Ticket</span>
                    <strong>${escapar(datos.numero)}</strong>
                </div>

                <div class="linea">
                    <span>Ingreso</span>
                    <strong>${escapar(datos.fecha)}</strong>
                </div>

                <div class="linea">
                    <span>Ubicación</span>
                    <strong>${escapar(datos.ubicacion)}</strong>
                </div>

                <div class="linea">
                    <span>Vehículo</span>
                    <strong>${escapar(datos.tipo)}</strong>
                </div>

                <div class="linea">
                    <span>Categoría</span>
                    <strong>${escapar(datos.categoria)}</strong>
                </div>

                <div class="separador"></div>

                <div class="pie">
                    <strong>Conserve este ticket para su salida.</strong>
                    <p class="aviso-extravio">EN CASO DE PÉRDIDA DEL TICKET,<br>DEBE PAGAR Bs 50.</p>
                    <p class="pequeno">COMPROBANTE SIN VALOR FISCAL</p>
                    <p>makroabastogranvia.com.bo</p>
                </div>
            </div>
        `;
    }

    function construirSalida(datos) {
        const sinCobro = Boolean(datos.sin_cobro);

        const importe = Number(datos.total ?? 0);
        const total = Number.isFinite(importe)
            ? importe.toFixed(2)
            : '0.00';

        return `
            <div class="ticket">
                <div class="centrado">
                    <div class="empresa">PAR-KING SRL</div>
                    <div>COMPROBANTE DE PARQUEO</div>
                </div>

                <div class="separador"></div>

                <div class="linea">
                    <span>ESPACIO</span>
                    <strong>${escapar(datos.ubicacion || (datos.piso + ' / ' + datos.espacio))}</strong>
                </div>

                <div class="linea">
                    <span>PLACA</span>
                    <strong>${escapar(datos.placa)}</strong>
                </div>

                <div class="linea">
                    <span>VEHÍCULO</span>
                    <strong>${escapar(datos.tipo_vehiculo || datos.tipo)}</strong>
                </div>

                <div class="separador"></div>

                <div class="linea">
                    <span>INGRESO</span>
                    <strong>${escapar(datos.fecha_ingreso)}</strong>
                </div>

                <div class="linea">
                    <span>SALIDA</span>
                    <strong>${escapar(datos.fecha_salida)}</strong>
                </div>

                <div class="linea">
                    <span>TARIFA</span>
                    <strong>${escapar(sinCobro ? 'SIN COBRO' : datos.tarifa)}</strong>
                </div>

                <div class="linea">
                    <span>TIEMPO</span>
                    <strong>${escapar(datos.tiempo)}</strong>
                </div>

               // <div class="separador"></div>

                // <div class="linea total">
                //     <span>TOTAL BS</span>
                //     <strong>${sinCobro ? 'Bs 0.00' : 'Bs ' + total}</strong>
                // </div>

                <div class="pie">
                    <p class="pequeno">EN CASO DE EXTRAVIO DEL TIQUET DEBE PAGAR 50</p>
                </div>
            </div>
        `;
    }

    async function imprimirIngreso(datos) {
        if (!datos) {
            throw new Error('No se recibieron los datos del ingreso.');
        }

        return imprimirHTML(construirIngreso(datos));
    }

    async function imprimirSalida(datos) {
        if (!datos) {
            throw new Error('No se recibieron los datos de la salida.');
        }

        return imprimirHTML(construirSalida(datos));
    }

    async function imprimirElemento(selector, nombreImpresora) {
        const elemento = document.querySelector(selector);

        if (!elemento) {
            throw new Error('No se encontró el contenido: ' + selector);
        }

        return imprimirHTML(elemento.outerHTML, nombreImpresora);
    }

    window.Impresora = {
        conectar,
        listarImpresoras,
        imprimirHTML,
        imprimirElemento,
        imprimirIngreso,
        imprimirSalida
    };

})(window);
