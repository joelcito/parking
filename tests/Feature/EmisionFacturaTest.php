<?php

namespace Tests\Feature;

use App\Http\Controllers\ConfiguracionParqueoController;
use App\Http\Controllers\SiatController;
use App\Http\Requests\ConfiguracionParqueoRequest;
use App\Mail\FacturaEmitida;
use App\Models\Factura;
use App\Models\Recepcion;
use App\Models\SiatMotivoAnulacion;
use App\Models\SiatTipoDocumentoIdentidad;
use App\Models\SiatTipoMetodoPago;
use App\Models\SiatUnidadMedida;
use App\Models\Usuario;
use App\Services\FacturaOfflineService;
use App\Services\FacturaService;
use App\Services\ImpresionFacturaService;
use App\Services\RecepcionService;
use App\Services\SiatFacturacionService;
use App\Services\TarifarioService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class EmisionFacturaTest extends TestCase
{
    private Recepcion $recepcion;

    private SiatFacturacionService $transporte;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(12, 0));
        Storage::fake('local');
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        DB::connection()->getPdo()->sqliteCreateFunction('IF', fn ($condicion, $verdadero, $falso) => $condicion ? $verdadero : $falso, 3, \PDO::SQLITE_DETERMINISTIC);
        Schema::disableForeignKeyConstraints();
        Schema::dropAllTables();
        Schema::create('tarifarios', function (Blueprint $table): void {
            $table->id();
            $table->string('tipo_vehiculo');
            $table->integer('desde_minutos');
            $table->integer('hasta_minutos');
            $table->unsignedBigInteger('usuario_creador_id')->nullable();
            $table->unsignedBigInteger('usuario_modificador_id')->nullable();
            $table->unsignedBigInteger('usuario_eliminador_id')->nullable();
            $table->decimal('precio', 10, 2);
            $table->boolean('estado')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
        foreach (glob(database_path('migrations/*.php')) as $archivo) {
            if (str_contains($archivo, 'create_tarifarios_table') || str_contains($archivo, 'modificar_estado_enum')) {
                continue;
            }
            (require $archivo)->up();
        }
        Schema::enableForeignKeyConstraints();
        config(['control.VERSION' => 'V2', 'control.MODALIDAD' => 2, 'control.AMBIENTE' => 2, 'control.CONFIGURACION_PARQUEO' => 1]);
        DB::table('roles')->insert(['id' => 1, 'nombre' => 'Operador']);
        DB::table('sucursales')->insert(['id' => 1, 'codigo_sucursal' => '0', 'municipio' => 'La Paz']);
        DB::table('punto_ventas')->insert(['id' => 1, 'sucursal_id' => 1, 'codigoPuntoVenta' => '0']);
        DB::table('usuarios')->insert(['id' => 1, 'rol_id' => 1, 'sucursal_id' => 1, 'punto_venta_id' => 1, 'nombres' => 'Operador', 'email' => 'operador@example.test', 'password' => 'test']);
        $this->actingAs(Usuario::findOrFail(1));
        SiatTipoDocumentoIdentidad::factory()->create(['tipo_clasificador' => '1']);
        SiatTipoMetodoPago::factory()->create(['tipo_clasificador' => '1', 'descripcion' => 'EFECTIVO']);
        DB::table('configuracion_parqueos')->insert(['id' => 1, 'nombre_comercial' => 'Parqueo', 'nit' => '123456789', 'razon_social' => 'Parqueo & Hijos', 'codigo_sistema' => 'SISTEMA', 'api_token' => 'test', 'actividad_economica_siat' => '522000', 'producto_siat' => '67110', 'unidad_medida_siat' => 58, 'leyenda_siat' => 'Leyenda de prueba', 'codigo_cafc' => 'CAFC-PRUEBA']);
        DB::table('cuis')->insert(['id' => 1, 'sucursal_id' => 1, 'punto_venta_id' => 1, 'codigo' => 'CUIS', 'version' => 'V2', 'codigo_ambiente' => 2, 'fechaVigencia' => now()->addYear()]);
        DB::table('cufds')->insert(['id' => 1, 'sucursal_id' => 1, 'punto_venta_id' => 1, 'cuis_id' => 1, 'version' => 'V2', 'codigo_ambiente' => 2, 'codigo' => 'CUFD', 'codigo_control' => 'AABB', 'codigo_interno' => 'INTERNO', 'direccion' => 'Calle 1', 'fecha_vigencia' => now()->addDay(), 'created_at' => now()->subHour()]);
        DB::table('producto_servicios')->insert(['sucursal_id' => 1, 'punto_venta_id' => 1, 'codigo_ambiente' => 2, 'codigo_actividad' => '522000', 'codigo_producto' => '67110']);
        DB::table('url_apis_servicios_siat')->insert(['nombre' => 'url_servicio_facturacion_compra_venta', 'ambiente' => 2, 'modalidad' => 2, 'version' => 'V2', 'url_servicio' => 'https://example.test/siat']);
        DB::table('pisos')->insert(['id' => 1, 'nombre' => 'Planta baja', 'capacidad' => 1]);
        DB::table('espacios')->insert(['id' => 1, 'piso_id' => 1, 'codigo' => 'A1', 'tipo' => 'vehiculo', 'estado' => 'ocupado']);
        DB::table('autos')->insert(['id' => 1, 'placa' => 'ABC123', 'tipo' => 'vehiculo', 'categoria_parqueo' => 'cliente']);
        DB::table('asignaciones_espacios')->insert(['auto_id' => 1, 'espacio_id' => 1, 'fecha_asignacion' => now()->subHour(), 'estado' => true]);
        DB::table('configuraciones_cobro')->insert(['tipo_vehiculo' => 'vehiculo', 'tarifa_diaria' => 100, 'recargo_ticket_extraviado' => 10]);
        DB::table('tarifarios')->insert(['tipo_vehiculo' => 'vehiculo', 'desde_minutos' => 0, 'hasta_minutos' => 1440, 'precio' => 100]);
        $this->recepcion = Recepcion::create(['auto_id' => 1, 'espacio_id' => 1, 'usuario_recepcion_id' => 1, 'fecha_hora_ingreso' => now()->subHour(), 'estado' => 'activo']);
        $this->transporte = Mockery::mock(SiatFacturacionService::class);
        $this->app->instance(SiatFacturacionService::class, $this->transporte);
    }

    /** @return array<string, mixed> */
    private function datos(): array
    {
        return ['requiere_factura' => 1, 'ticket_perdido' => false, 'descuento' => 0, 'metodo_pago' => '1', 'nit_cliente' => '12345', 'razon_social_cliente' => 'Flores & Hijos', 'tipo_documento' => 1, 'tipo_moneda' => 1, 'tipo_facturacion' => 'online', 'excepcion' => false];
    }

    /** @return array<string, mixed> */
    private function respuesta(int $estado, bool $transaccion = true): array
    {
        return ['estado' => 'success', 'resultado' => ['RespuestaServicioFacturacion' => ['codigoEstado' => $estado, 'transaccion' => $transaccion, 'codigoRecepcion' => 'RECEPCION']]];
    }

    public function test_usuario_solo_admite_puntos_de_venta_de_su_sucursal(): void
    {
        $permiso = DB::table('permisos')->insertGetId(['nombre' => 'Usuarios', 'slug' => 'gestionar_usuarios', 'modulo' => 'Usuarios']);
        DB::table('rol_permiso')->insert(['rol_id' => 1, 'permiso_id' => $permiso, 'usuario_asignador_id' => 1]);
        DB::table('sucursales')->insert(['id' => 2, 'codigo_sucursal' => '1', 'nombre' => 'Sucursal Sur']);
        DB::table('punto_ventas')->insert(['id' => 2, 'sucursal_id' => 2, 'codigoPuntoVenta' => '0', 'nombrePuntoVenta' => 'Caja Sur']);
        $this->get(route('usuarios.index'))->assertOk()->assertSee('Sucursal Sur')->assertSee('Caja Sur');
        $datos = ['nombres' => 'Cajero', 'email' => 'cajero@example.test', 'rol_id' => 1, 'password' => 'prueba123', 'sucursal_id' => 1, 'punto_venta_id' => 1];
        $this->postJson(route('usuarios.store'), $datos)->assertCreated()->assertJsonPath('data.punto_venta_id', 1);
        $ruta = route('usuarios.update', Usuario::where('email', $datos['email'])->firstOrFail());
        unset($datos['password']);
        $datos['sucursal_id'] = 2;
        $this->putJson($ruta, $datos)->assertUnprocessable()->assertJsonValidationErrors('punto_venta_id');
        $datos['punto_venta_id'] = 2;
        $this->putJson($ruta, $datos)->assertOk()->assertJsonPath('data.sucursal_id', 2)->assertJsonPath('data.punto_venta_id', 2);
        $datos['sucursal_id'] = null;
        unset($datos['punto_venta_id']);
        $this->putJson($ruta, $datos)->assertOk()->assertJsonPath('data.punto_venta_id', null);
    }

    public function test_evento_significativo_registra_el_cufd_original_y_el_nuevo_sin_reenvios(): void
    {
        $permiso = DB::table('permisos')->insertGetId(['nombre' => 'Gestionar configuración', 'slug' => 'gestionar_configuracion', 'modulo' => 'Configuración']);
        DB::table('rol_permiso')->insert(['rol_id' => 1, 'permiso_id' => $permiso, 'usuario_asignador_id' => 1]);
        DB::table('siat_evento_significativos')->insert(['id' => 5, 'codigo_clasificador' => '1', 'descripcion' => 'Corte de internet']);
        foreach (['url_facturacion_operaciones', 'url_facturacionCodigos'] as $nombre) {
            DB::table('url_apis_servicios_siat')->insert(['nombre' => $nombre, 'ambiente' => 2, 'modalidad' => 2, 'version' => 'V2', 'url_servicio' => 'https://example.test/siat']);
        }
        $datos = ['siat_evento_significativo_id' => 5, 'cufd_evento_id' => 1, 'descripcion' => 'Corte', 'fecha_ini_evento' => '2026-12-10T11:10', 'fecha_fin_evento' => '2026-12-10T11:30'];
        $guardar = route('evento_significativo.guardar');
        $this->get(route('evento_significativo.listado'))->assertOk()->assertSee('Corte de internet')
            ->assertSee('href="'.route('evento_significativo.listado').'"', false);
        $this->postJson($guardar, ['fecha_fin_evento' => '2026-12-10T13:00'] + $datos)->assertUnprocessable();
        $this->postJson($guardar, ['cufd_evento_id' => 99] + $datos)->assertUnprocessable();
        $this->postJson($guardar, $datos)->assertOk();
        $this->postJson($guardar, ['id' => 1, 'descripcion' => 'Interrupción'] + $datos)->assertOk();
        $this->postJson(route('evento_significativo.ajaxListado'))->assertOk()->assertJsonPath('listado', fn (string $html): bool => str_contains($html, 'Interrupción'));
        $siat = Mockery::mock(SiatController::class)->makePartial();
        $this->app->instance(SiatController::class, $siat);
        $siat->shouldReceive('cufd')->once()->andReturn(json_encode(['estado' => 'success', 'resultado' => ['RespuestaCufd' => ['transaccion' => true, 'codigo' => 'NUEVO', 'codigoControl' => 'BB', 'direccion' => 'Calle', 'fechaVigencia' => now()->addDay()->toDateTimeString()]]]));
        $siat->shouldReceive('registroEventoSignificativo')->once()->with('test', 'https://example.test/siat', Mockery::subset(['cufd' => 'NUEVO', 'cufdEvento' => 'CUFD', 'codigoMotivoEvento' => '1', 'fechaHoraFinEvento' => '2026-12-10T11:30:00.000']))->andReturn(['transaccion' => true, 'codigoRecepcionEventoSignificativo' => 123]);
        $registrar = route('evento_significativo.registrar', 1);
        $this->postJson($registrar)->assertOk();
        $this->assertSame('NUEVO', $siat->verificarConeccion(1, 1, 1, 2)['cufd']->codigo);
        $this->assertDatabaseCount('cufds', 2);
        $this->assertDatabaseHas('eventos_significativos', ['codigo_recepcion' => '123', 'cufd_evento_id' => 1, 'cufd_activo_id' => 2]);
        $this->postJson($registrar)->assertConflict();
        $this->deleteJson(route('evento_significativo.eliminar', 1))->assertConflict();
        $this->postJson($guardar, $datos)->assertOk();
        $this->deleteJson(route('evento_significativo.eliminar', 2))->assertOk();
        $this->assertSoftDeleted('eventos_significativos', ['id' => 2]);
    }

    #[TestWith(['V2'])]
    #[TestWith(['V3'])]
    public function test_envio_opcional_y_datos_de_la_visita_anterior(string $version): void
    {
        config(['control.VERSION' => $version]);
        foreach (['cufds', 'cuis', 'url_apis_servicios_siat'] as $tabla) {
            DB::table($tabla)->update(['version' => $version]);
        }
        DB::table('url_apis_servicios_siat')->insert(['nombre' => 'url_verificacion_factura', 'ambiente' => 2, 'url_servicio' => 'https://example.test/verificar']);
        Mail::fake();
        config(['mail.default' => 'smtp']);
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos() + ['correo_cliente' => 'invalido'])
            ->assertJsonValidationErrors('correo_cliente');
        Mail::assertNothingSent();
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos() + [
            'correo_cliente' => 'cliente@example.test', 'complemento' => 'A5',
        ])->assertOk();
        $factura = Factura::firstOrFail();
        Mail::assertSent(FacturaEmitida::class, function (FacturaEmitida $correo) use ($factura): bool {
            $correo->assertSeeInHtml('Flores & Hijos')->assertDontSeeInHtml('Cerrar ventana');
            $correo->assertSeeInHtml('Parqueo & Hijos')->assertSeeInHtml('N.º 1')->assertSeeInHtml('PDF');
            $correo->assertSeeInHtml('http://infinitassoluciones.net')->assertSeeInHtml('Infinitas Soluciones');
            $this->assertCount(2, $correo->rawAttachments);
            $pdf = $correo->rawAttachments[0];
            $this->assertSame('factura-1.pdf', $pdf['name']);
            $this->assertSame('application/pdf', $pdf['options']['mime']);
            $this->assertStringStartsWith('%PDF-', $pdf['data']);
            $this->assertStringContainsString('/Type /Page', $pdf['data']);
            $this->assertStringContainsString('http://infinitassoluciones.net', $pdf['data']);
            $this->assertStringContainsString('https://example.test/verificar', $pdf['data']);
            $this->assertSame(1, preg_match_all('~/Type\s*/Page\b~', $pdf['data']));
            $correo->assertHasAttachedData($factura->xml_fiscal, 'factura-1.xml', ['mime' => 'application/xml']);

            return $correo->hasTo('cliente@example.test');
        });

        $visita = Recepcion::create(['auto_id' => 1, 'espacio_id' => 1, 'usuario_recepcion_id' => 1, 'fecha_hora_ingreso' => now()->subMinutes(30), 'estado' => 'activo']);
        $url = '/parqueo/cobros/'.$visita->id.'/calcular?tipo_facturacion=offline';
        $this->getJson($url)->assertOk()->assertJsonPath('data.facturacion.clienteAnterior.nit_cliente', '12345')
            ->assertJsonPath('data.facturacion.clienteAnterior.razon_social_cliente', 'Flores & Hijos')
            ->assertJsonPath('data.facturacion.clienteAnterior.complemento', 'A5')
            ->assertJsonMissingPath('data.facturacion.clienteAnterior.correo_cliente');
        $factura->update(['estado' => 'anulada']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.facturacion.clienteAnterior', null);
    }

    public function test_correo_deshabilitado_avisa_sin_registrar_el_xml_en_logs(): void
    {
        Mail::fake();
        config(['mail.default' => 'log']);
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $respuesta = $this->postJson('/parqueo/cobros/1/confirmar', $this->datos() + ['correo_cliente' => 'cliente@example.test']);
        $respuesta->assertOk();
        $this->assertStringContainsString('deshabilitado', $respuesta->json('message'));
        Mail::assertNothingSent();
    }

    public function test_fallo_de_correo_conserva_la_factura_y_el_pago(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP no disponible'));
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $respuesta = $this->postJson('/parqueo/cobros/1/confirmar', $this->datos() + ['correo_cliente' => 'cliente@example.test']);
        $respuesta->assertOk()->assertJsonPath('data.estado_siat', 'aceptada');
        $this->assertStringContainsString('No se pudo enviar', $respuesta->json('message'));
        $this->assertDatabaseHas('facturas', ['estado' => 'pagada', 'estado_facturacion' => 'facturada']);
    }

    public function test_rechazo_no_registra_cobro_ni_salida(): void
    {
        $this->transporte->shouldReceive('ejecutar')->once()->andReturnUsing(function (): array {
            $this->assertDatabaseCount('facturas', 0);
            $this->assertSame('activo', $this->recepcion->fresh()->estado);

            return $this->respuesta(904, false);
        });
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertStatus(422);
        $this->assertDatabaseCount('facturas', 0);
        $this->assertDatabaseCount('factura_detalles', 0);
        $this->assertDatabaseHas('recepciones', ['id' => 1, 'estado' => 'activo', 'fecha_hora_salida' => null]);
        $this->assertDatabaseHas('espacios', ['id' => 1, 'estado' => 'ocupado']);
        $this->assertDatabaseHas('asignaciones_espacios', ['auto_id' => 1, 'estado' => true, 'fecha_fin' => null]);
    }

    public function test_modal_de_cobro_solo_incluye_iva_en_v3(): void
    {
        config(['control.VERSION' => 'V2']);
        $this->view('cobros.components.modal-charge')->assertDontSee('IVA (13%)')->assertDontSee('charge-iva-line');

        config(['control.VERSION' => 'V3']);
        $this->view('cobros.components.modal-charge')->assertSee('IVA (13%) incluido')->assertSee('Subtotal neto')
            ->assertDontSee('referencial')->assertDontSee('charge-fiscal-summary')->assertDontSee('Descuento');
    }

    public function test_aceptacion_v2_guarda_detalles_despues_de_emitir(): void
    {
        $this->transporte->shouldReceive('ejecutar')->once()->withArgs(function ($metodo, $nombre, $solicitud, $version): bool {
            $this->assertSame('recepcionFactura', $metodo);
            $this->assertSame('V2', $version);
            $this->assertSame(hash('sha256', $solicitud['archivo']), $solicitud['hashArchivo']);
            $xml = gzdecode($solicitud['archivo']);
            $this->assertStringContainsString('<montoTotal>100.00</montoTotal>', $xml);
            $this->assertStringContainsString('<complemento xsi:nil="true"', $xml);
            $this->assertStringContainsString('Flores &amp; Hijos', $xml);
            $this->assertStringNotContainsString('Signature', $xml);
            $this->assertSame('activo', $this->recepcion->fresh()->estado);

            return true;
        })->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertOk()->assertJsonPath('data.estado_siat', 'aceptada');
        $this->assertDatabaseCount('factura_detalles', 1);
        $leyenda = (string) simplexml_load_string(Factura::firstOrFail()->xml_fiscal)->cabecera->leyenda;
        $this->assertContains($leyenda, config('facturacion.leyendas'));
        $this->assertDatabaseHas('facturas', ['numero' => '1', 'monto_total' => 100, 'numero_fiscal' => 1, 'version' => 'V2']);
        $this->assertDatabaseHas('espacios', ['id' => 1, 'estado' => 'disponible']);
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertStatus(422);
        $this->assertDatabaseCount('facturas', 1);
        $cuf = Factura::firstOrFail()->cuf;
        $migracion = require database_path('migrations/2026_12_10_145947_corregir_numero_de_facturas.php');
        $migracion->down();
        $this->assertSame($cuf, Factura::firstOrFail()->numero);
        $migracion->up();
        $this->assertDatabaseHas('facturas', ['numero' => '1', 'numero_fiscal' => 1, 'cuf' => $cuf]);
    }

    #[TestWith([6, 5.31, 0.69])]
    #[TestWith([8, 7.08, 0.92])]
    #[TestWith([10, 8.85, 1.15])]
    #[TestWith([13, 11.50, 1.50])]
    #[TestWith([15, 13.27, 1.73])]
    #[TestWith([20, 17.70, 2.30])]
    #[TestWith([25, 22.12, 2.88])]
    #[TestWith([30, 26.55, 3.45])]
    #[TestWith([40, 35.40, 4.60])]
    public function test_v3_el_total_del_xml_y_del_cobro_es_el_precio_del_tarifario(int $precio, float $neto, float $iva): void
    {
        config(['control.VERSION' => 'V3']);
        foreach (['cufds', 'cuis', 'url_apis_servicios_siat'] as $tabla) {
            DB::table($tabla)->update(['version' => 'V3']);
        }
        DB::table('tarifarios')->update(['precio' => $precio]);
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertOk()
            ->assertJsonPath('data.monto_total', number_format($precio, 2, '.', ''));
        $factura = Factura::firstOrFail();
        $xml = simplexml_load_string($factura->xml_fiscal);
        $this->assertSame($neto, (float) $xml->detalle->precioNetoUnitario);
        $this->assertSame($neto, (float) $xml->cabecera->totalPrecioNeto);
        $this->assertSame($iva, (float) $xml->cabecera->iva);
        $this->assertEquals($precio, round($neto + $iva, 2));
        $this->assertEquals($precio, (float) $xml->cabecera->montoaPagar);
        $this->assertEquals($precio, (float) $xml->cabecera->montoTotalMoneda);
        $this->assertEquals($precio, (float) $factura->monto_total);
    }

    public function test_no_se_admiten_descuentos_en_cobros(): void
    {
        $this->getJson('/parqueo/cobros/1/calcular?descuento=1')->assertJsonValidationErrors('descuento');
        $this->postJson('/parqueo/cobros/1/confirmar', array_merge($this->datos(), ['descuento' => 1]))->assertJsonValidationErrors('descuento');
        $this->assertDatabaseCount('facturas', 0);
    }

    #[TestWith([240])]
    #[TestWith([360])]
    public function test_dentro_de_tolerancia_no_se_factura_cero(int $segundos): void
    {
        DB::table('configuraciones_cobro')->update(['minutos_tolerancia' => 6]);
        $this->recepcion->update(['fecha_hora_ingreso' => now()->subSeconds($segundos)]);
        $this->transporte->shouldNotReceive('ejecutar');
        $this->getJson('/parqueo/cobros/1/calcular?requiere_factura=1&tipo_facturacion=online')->assertOk()
            ->assertJsonPath('data.puede_salir_sin_cobro', true)->assertJsonPath('data.monto_total', 0)
            ->assertJsonPath('data.facturacion', null);
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertUnprocessable();
        $this->assertDatabaseCount('facturas', 0);
        Storage::disk('local')->assertMissing('emisiones/recepcion-1.json');
        $this->getJson('/parqueo/cobros/1/calcular?requiere_factura=0&ticket_perdido=1')->assertOk()
            ->assertJsonPath('data.puede_salir_sin_cobro', false)->assertJsonPath('data.monto_total', 10);
    }

    #[TestWith([5, '4.42', '0.57', '4.99'])]
    #[TestWith([7, '6.19', '0.80', '6.99'])]
    public function test_v3_en_linea_suma_neto_e_iva_al_superar_tolerancia(int $tarifa, string $neto, string $iva, string $total): void
    {
        config(['control.VERSION' => 'V3']);
        foreach (['cufds', 'cuis', 'url_apis_servicios_siat'] as $tabla) {
            DB::table($tabla)->update(['version' => 'V3']);
        }
        DB::table('configuraciones_cobro')->update(['minutos_tolerancia' => 6]);
        $this->recepcion->update(['fecha_hora_ingreso' => now()->subSeconds(361)]);
        DB::table('tarifarios')->update(['precio' => $tarifa]);
        $this->getJson('/parqueo/cobros/1/calcular?requiere_factura=0')->assertOk()
            ->assertJsonPath('data.puede_salir_sin_cobro', false)->assertJsonPath('data.monto_total', (float) $total);
        $this->transporte->shouldReceive('ejecutar')->once()->withArgs(function ($metodo, $nombre, $solicitud, $version) use ($total, $neto, $iva): bool {
            $xml = simplexml_load_string(gzdecode($solicitud['archivo']));
            $this->assertSame($neto, (string) $xml->cabecera->totalPrecioNeto);
            $this->assertSame($iva, (string) $xml->cabecera->iva);
            $this->assertSame($total, (string) $xml->cabecera->montoaPagar);
            $this->assertSame($total, (string) $xml->cabecera->montoTotalMoneda);

            return $metodo === 'recepcionFactura' && $version === 'V3';
        })->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())
            ->assertOk()->assertJsonPath('data.monto_total', $total);
    }

    #[TestWith([5, 4.42, 0.57, false])]
    #[TestWith([7, 6.19, 0.80, false])]
    #[TestWith([5, 4.42, 0.57, true])]
    #[TestWith([7, 6.19, 0.80, true])]
    public function test_v3_suma_neto_e_iva_y_respeta_el_estado_del_siat(int $tarifa, float $neto, float $iva, bool $offline): void
    {
        config(['control.VERSION' => 'V3']);
        foreach (['cufds', 'cuis', 'url_apis_servicios_siat'] as $tabla) {
            DB::table($tabla)->update(['version' => 'V3']);
        }
        DB::table('tarifarios')->update(['precio' => $tarifa]);
        if ($offline) {
            $this->transporte->shouldNotReceive('ejecutar');
        } else {
            $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(902, false));
        }
        $calculo = app(FacturaService::class)->calcularMontoACobrar($this->recepcion);
        $total = round($neto + $iva, 2);
        $this->assertSame($total, $calculo['monto_total']);
        $this->assertSame($neto, $calculo['precio_neto']);
        $this->assertSame($iva, $calculo['iva']);
        $this->assertSame($iva, $calculo['iva_incluido']);
        $this->assertEquals($total, round($calculo['precio_neto'] + $calculo['iva_incluido'], 2));
        $datos = $this->datos();
        if ($offline) {
            $datos['tipo_facturacion'] = 'offline';
            $datos['cufd_offLine'] = 1;
            $datos['uso_cafc'] = 'No';
            $datos['fecha_emision_offLine'] = now('America/La_Paz')->format('Y-m-d');
            $datos['hora_emision_offLine'] = now('America/La_Paz')->subMinute()->format('H:i');
        }
        $respuesta = $this->postJson('/parqueo/cobros/1/confirmar', $datos);
        if ($offline) {
            $respuesta->assertOk()->assertJsonPath('data.estado_siat', 'pendiente_envio');
            $xml = simplexml_load_string(Factura::firstOrFail()->xml_fiscal);
            $this->assertEquals($total, (float) $xml->cabecera->montoaPagar);
            $this->assertEquals($neto, (float) $xml->cabecera->totalPrecioNeto);
            $this->assertEquals($iva, (float) $xml->cabecera->iva);

            return;
        }
        $respuesta->assertUnprocessable();
        $this->assertDatabaseCount('facturas', 0);
        $this->assertSame('activo', $this->recepcion->fresh()->estado);
    }

    public function test_v3_offline_emite_solo_la_multa_configurada(): void
    {
        config(['control.VERSION' => 'V3']);
        foreach (['cufds', 'cuis', 'url_apis_servicios_siat'] as $tabla) {
            DB::table($tabla)->update(['version' => 'V3']);
        }
        DB::table('configuraciones_cobro')->update(['recargo_ticket_extraviado' => 50]);
        $this->transporte->shouldNotReceive('ejecutar');
        $this->postJson('/parqueo/cobros/1/confirmar', array_merge($this->datos(), [
            'ticket_perdido' => true, 'tipo_facturacion' => 'offline', 'cufd_offLine' => 1, 'uso_cafc' => 'No',
            'fecha_emision_offLine' => now('America/La_Paz')->format('Y-m-d'),
            'hora_emision_offLine' => now('America/La_Paz')->subMinute()->format('H:i'),
        ]))->assertOk()->assertJsonPath('data.monto_total', '50.00');
        $xml = simplexml_load_string(Factura::firstOrFail()->xml_fiscal);
        $this->assertCount(1, $xml->detalle);
        $this->assertSame('TICKET', (string) $xml->detalle->codigoProducto);
        $this->assertSame('44.25', (string) $xml->detalle->subTotal);
        $this->assertSame('5.75', (string) $xml->cabecera->iva);
        $this->assertSame('50.00', (string) $xml->cabecera->montoaPagar);
    }

    #[TestWith(['V3', false, 13, 1.50, 'PARQUEO'])]
    #[TestWith(['V3', true, 50, 5.75, 'TICKET'])]
    #[TestWith(['V2', true, 50, 0.0, 'TICKET'])]
    public function test_la_multa_configurada_reemplaza_toda_la_estadia(string $version, bool $perdido, int $total, float $iva, string $producto): void
    {
        config(['control.VERSION' => $version]);
        foreach (['cufds', 'cuis', 'url_apis_servicios_siat'] as $tabla) {
            DB::table($tabla)->update(['version' => $version]);
        }
        $this->recepcion->update(['fecha_hora_ingreso' => now()->subHours(3)]);
        DB::table('tarifarios')->update(['precio' => 13]);
        DB::table('configuraciones_cobro')->update(['recargo_ticket_extraviado' => 50]);
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', array_merge($this->datos(), [
            'ticket_perdido' => $perdido,
        ]))->assertOk()->assertJsonPath('data.monto_total', $total.'.00');
        $this->assertDatabaseHas('facturas', ['subtotal' => $perdido ? 0 : 13, 'multa_ticket_perdido' => $perdido ? 50 : 0, 'descuento' => 0, 'monto_total' => $total]);
        $xml = simplexml_load_string(Factura::firstOrFail()->xml_fiscal);
        $cabecera = $xml->cabecera;
        $this->assertCount(1, $xml->detalle);
        $this->assertSame($producto, (string) $xml->detalle->codigoProducto);
        $this->assertEquals(0, (float) $cabecera->descuentoAdicional);
        $this->assertEquals($total - $iva, (float) $xml->detalle->subTotal);
        if ($version === 'V2') {
            $this->assertEquals($total, (float) $cabecera->montoTotal);

            return;
        }
        $this->assertEquals($total, (float) $cabecera->montoaPagar);
        $this->assertSame($iva, round((float) $cabecera->iva, 2));
        $this->assertEqualsWithDelta((float) $cabecera->totalPrecioNeto, (float) $xml->detalle->subTotal - (float) $cabecera->descuentoAdicional, 0.00001);
        $this->assertEqualsWithDelta($total, (float) $cabecera->totalPrecioNeto + (float) $cabecera->iva, 0.00001);
    }

    #[TestWith([null, '0'])]
    #[TestWith(['', '0'])]
    #[TestWith(['1A', '1A'])]
    public function test_v3_genera_cuis_cufd_y_desglosa_el_iva_de_la_tarifa(?string $complemento, string $esperado): void
    {
        config(['control.VERSION' => 'V3']);
        $this->habilitarSincronizacionCatalogos();
        DB::table('tarifarios')->update(['precio' => 8]);
        DB::table('url_apis_servicios_siat')->update(['version' => 'V3']);
        DB::table('url_apis_servicios_siat')->insert(['nombre' => 'url_facturacionCodigos', 'ambiente' => 2, 'modalidad' => 2, 'version' => 'V3', 'url_servicio' => 'https://example.test/codigos']);
        $siat = Mockery::mock(SiatController::class)->makePartial();
        $this->app->instance(SiatController::class, $siat);
        $siat->shouldReceive('cuis')->once()->andReturn(json_encode(['estado' => 'success', 'resultado' => ['RespuestaCuis' => ['transaccion' => true, 'codigo' => 'CUIS3', 'fechaVigencia' => now()->addYear()->toDateTimeString()]]]));
        $this->postJson(route('sucursal.ajaxGeneraCuis'), ['punto' => 1], ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonPath('estado', 'success');
        $cuis = DB::table('cuis')->where('version', 'V3')->where('codigo', 'CUIS3')->first();
        $siat->shouldReceive('cufd')->once()->andReturn(json_encode(['estado' => 'success', 'resultado' => ['RespuestaCufd' => ['transaccion' => true, 'codigo' => 'CUFD3', 'codigoControl' => 'BB', 'codigoInterno' => 'INTERNO', 'direccion' => 'Calle', 'fechaVigencia' => now()->addDay()->toDateTimeString()]]]));
        $this->assertTrue($siat->verificarConeccion(1, $cuis->id, 1, 2)['estado']);
        $this->assertDatabaseHas('cufds', ['version' => 'V3', 'codigo' => 'CUFD3', 'codigo_interno' => 'INTERNO']);
        $this->travel(2)->seconds();
        $this->transporte->shouldReceive('ejecutar')->once()->withArgs(function ($metodo, $nombre, $solicitud, $version): bool {
            $xml = gzdecode($solicitud['archivo']);
            $this->assertSame('V3', $version);
            foreach (['<subTotalNeto>7.08</subTotalNeto>', '<totalPrecioNeto>7.08</totalPrecioNeto>', '<subTotal>7.08</subTotal>', '<descuentoAdicional>0.00</descuentoAdicional>', '<iva>0.92</iva>', '<montoaPagar>8.00</montoaPagar>', '<precioNetoUnitario>7.08</precioNetoUnitario>', '<codigoInterno>INTERNO</codigoInterno>', '<cufd>CUFD3</cufd>'] as $campo) {
                $this->assertStringContainsString($campo, $xml);
            }
            $this->assertStringNotContainsString('<montoTotal>', $xml);

            return true;
        })->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos() + ['complemento' => $complemento])->assertOk()->assertJsonPath('data.monto_total', '8.00');
        $factura = Factura::firstOrFail();
        $this->assertSame($esperado, $factura->complemento);
        $this->assertStringContainsString('<complemento>'.$esperado.'</complemento>', $factura->xml_fiscal);
        foreach (['rollo', 'carta', 'oficio'] as $formato) {
            $impresion = $this->get('/parqueo/facturas/1/imprimir/'.$formato)->assertOk()
                ->assertSee('<strong>NIT/CI/CEX:</strong> 12345</p>', false);
            if ($esperado === '0') {
                $impresion->assertDontSee('Complemento:');
            } else {
                $impresion->assertSee('<strong>Complemento:</strong> '.$esperado.'</p>', false);
            }
        }
        $this->assertDatabaseHas('facturas', ['iva' => 0.92, 'version' => 'V3', 'monto_total' => 8]);
    }

    public function test_v3_cuf_inexistente_permite_una_nueva_emision_solo_con_confirmacion_manual(): void
    {
        config(['control.VERSION' => 'V3']);
        DB::table('tarifarios')->update(['precio' => 8]);
        foreach (['cufds', 'cuis', 'url_apis_servicios_siat'] as $tabla) {
            DB::table($tabla)->update(['version' => 'V3']);
        }
        $url = '/parqueo/cobros/1/confirmar';
        $this->transporte->shouldReceive('ejecutar')->once()->with('recepcionFactura', Mockery::any(), Mockery::any(), 'V3')->andThrow(new \RuntimeException('Timeout'));
        $this->postJson($url, $this->datos())->assertStatus(422);
        $original = Storage::disk('local')->json('emisiones/recepcion-1.json');
        $rechazo = $this->respuesta(902, false);
        $rechazo['resultado']['RespuestaServicioFacturacion']['mensajesList'] = ['codigo' => 924];
        $this->transporte->shouldReceive('ejecutar')->twice()->with('verificacionEstadoFactura', Mockery::any(), Mockery::subset(['cuf' => $original['cuf']]), 'V3')->andReturn($this->respuesta(901, false), $rechazo);
        $this->postJson($url, $this->datos())->assertStatus(422)->assertJsonPath('message', fn (string $mensaje): bool => str_contains($mensaje, 'incierta'));
        $this->postJson($url, $this->datos())->assertStatus(422)->assertJsonPath('message', fn (string $mensaje): bool => str_contains($mensaje, '902/924'));
        $this->assertDatabaseCount('facturas', 0);
        $this->assertSame('activo', $this->recepcion->fresh()->estado);
        $this->transporte->shouldReceive('ejecutar')->once()->with('recepcionFactura', Mockery::any(), Mockery::any(), 'V3')->andReturn($this->respuesta(908));
        $this->postJson($url, $this->datos())->assertOk();
        $this->assertDatabaseCount('facturas', 1);
        $this->assertNotSame($original['cuf'], Factura::firstOrFail()->cuf);
        Storage::disk('local')->assertExists('emisiones/rechazada-1-'.$original['cuf'].'.json');
    }

    public function test_timeout_no_modifica_la_base_y_reintento_consulta_mismo_cuf(): void
    {
        $this->transporte->shouldReceive('ejecutar')->once()->with('recepcionFactura', Mockery::any(), Mockery::any(), 'V2')->andThrow(new \RuntimeException('Timeout SIAT'));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertStatus(422);
        $this->assertDatabaseCount('facturas', 0);
        $this->assertSame('activo', $this->recepcion->fresh()->estado);
        $respaldo = json_decode(Storage::disk('local')->get('emisiones/recepcion-1.json'), true);
        $this->transporte->shouldReceive('ejecutar')->once()->withArgs(fn ($metodo, $nombre, $solicitud): bool => $metodo === 'verificacionEstadoFactura' && $solicitud['cuf'] === $respaldo['cuf'])->andReturn($this->respuesta(690));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertOk();
        $this->assertDatabaseHas('facturas', ['cuf' => $respaldo['cuf']]);
    }

    #[TestWith([false])]
    #[TestWith([true])]
    #[TestWith([false, 'V3'])]
    public function test_cobro_offline_solo_envia_al_registrar_evento_de_la_jornada(bool $rechazoInicial, string $version = 'V2'): void
    {
        $this->habilitarSincronizacionCatalogos();
        DB::table('siat_evento_significativos')->insert(['id' => 5, 'codigo_clasificador' => '1', 'descripcion' => 'Corte de internet']);
        foreach (['url_facturacion_operaciones', 'url_facturacionCodigos'] as $nombre) {
            DB::table('url_apis_servicios_siat')->insert(['nombre' => $nombre, 'ambiente' => 2, 'modalidad' => 2, 'version' => $version, 'url_servicio' => 'https://example.test/siat']);
        }
        config(['control.VERSION' => $version]);
        foreach (['cufds', 'cuis', 'url_apis_servicios_siat'] as $tabla) {
            DB::table($tabla)->update(['version' => $version]);
        }
        DB::table('tarifarios')->update(['precio' => 8]);
        DB::table('configuraciones_cobro')->update(['minutos_tolerancia' => 0]);
        $config = ['nombre_comercial' => 'Parqueo', 'moneda' => 'BOB', 'simbolo_moneda' => 'Bs', 'estado' => 1];
        $siat = Mockery::mock(SiatController::class)->makePartial();
        $this->app->instance(SiatController::class, $siat);
        $siat->shouldNotReceive('verificarComunicacion');
        $siat->shouldNotReceive('verificarNit');
        $url = route('configuracion.update');
        $this->putJson($url, $config + ['modalidad' => 'OFFLINE'])->assertOk();
        $this->getJson(route('configuracion.show'))->assertOk()->assertJsonMissingPath('motivo_evento');
        $this->travel(10)->seconds();
        $this->getJson('/parqueo/cobros/1/calcular?tipo_facturacion=online')->assertOk()->assertJsonPath('data.facturacion.offlineConfigurado', true)
            ->assertJsonPath('data.precio_neto', $version === 'V3' ? 7.08 : 8)->assertJsonPath('data.monto_total', 8)->assertJsonPath('data.iva', $version === 'V3' ? 0.92 : 0);
        SiatTipoDocumentoIdentidad::factory()->create(['tipo_clasificador' => '5']);
        $datosNit = array_merge($this->datos(), ['tipo_documento' => 5, 'excepcion' => false]);
        $this->postJson('/parqueo/cobros/1/confirmar', $datosNit)->assertOk()->assertJsonPath('data.estado_siat', 'pendiente_envio');
        $this->assertDatabaseHas('facturas', ['tipo_facturacion' => 'offline', 'cufd_id' => 1, 'excepcion' => true]);
        $this->assertStringContainsString('<codigoExcepcion>1</codigoExcepcion>', Factura::firstOrFail()->xml_fiscal);
        $pendiente = Factura::firstOrFail();
        $pendiente->update([
            'excepcion' => false,
            'xml_fiscal' => str_replace('<codigoExcepcion>1</codigoExcepcion>', '<codigoExcepcion>0</codigoExcepcion>', $pendiente->xml_fiscal),
        ]);
        DB::table('espacios')->where('id', 1)->update(['estado' => 'ocupado']);
        DB::table('asignaciones_espacios')->insert(['auto_id' => 1, 'espacio_id' => 1, 'fecha_asignacion' => now()->subMinutes(5), 'estado' => true]);
        $segunda = Recepcion::create(['auto_id' => 1, 'espacio_id' => 1, 'usuario_recepcion_id' => 1, 'fecha_hora_ingreso' => now()->subMinutes(5), 'estado' => 'activo']);
        $this->postJson('/parqueo/cobros/'.$segunda->id.'/confirmar', $this->datos())->assertOk()->assertJsonPath('data.estado_siat', 'pendiente_envio');
        $this->assertStringContainsString('<codigoExcepcion>0</codigoExcepcion>', Factura::where('recepcion_id', $segunda->id)->firstOrFail()->xml_fiscal);
        $this->travel(1)->minutes();
        $siat->shouldReceive('cufd')->once()->andReturn(json_encode(['estado' => 'success', 'resultado' => ['RespuestaCufd' => ['transaccion' => true, 'codigo' => 'NUEVO', 'codigoInterno' => 'INTERNO3', 'codigoControl' => 'BB', 'direccion' => 'Calle', 'fechaVigencia' => now()->addDay()->toDateTimeString()]]]));
        if ($rechazoInicial) {
            $siat->shouldReceive('registroEventoSignificativo')->once()->andReturn(['transaccion' => false, 'mensajesList' => ['descripcion' => 'Rechazado']]);
        }
        $siat->shouldReceive('registroEventoSignificativo')->once()->andReturn(['transaccion' => true, 'codigoRecepcionEventoSignificativo' => 123]);
        $this->transporte->shouldReceive('ejecutar')->once()->with('recepcionPaqueteFactura', Mockery::any(), Mockery::on(function (array $solicitud) use ($version): bool {
            $this->assertSame('123', $solicitud['codigoEvento']);
            $this->assertSame(2, $solicitud['cantidadFacturas']);
            $this->assertSame('NUEVO', $solicitud['cufd']);
            $archivo = gzdecode($solicitud['archivo']);
            if ($version === 'V3') {
                $this->assertSame(2, substr_count($archivo, '<montoaPagar>8.00</montoaPagar>'));
                $this->assertSame(2, substr_count($archivo, '<complemento>0</complemento>'));
                $this->assertSame(2, substr_count($archivo, '<iva>0.92</iva>'));
            }
            $this->assertSame(2, substr_count($archivo, '<codigoExcepcion>0</codigoExcepcion>'));

            return true;
        }), $version)->andReturn($this->respuesta(901));
        $observacion = $this->respuesta(904);
        $mensajes = [['codigo' => 1037, 'descripcion' => 'NIT inválido', 'numeroArchivo' => 0]];
        if ($rechazoInicial) {
            $mensajes[] = ['codigo' => 1037, 'descripcion' => 'Otro NIT inválido', 'numeroArchivo' => 1];
        }
        $observacion['resultado']['RespuestaServicioFacturacion']['mensajesList'] = $rechazoInicial ? $mensajes : $mensajes[0];
        $this->transporte->shouldReceive('ejecutar')->times(3)->with('validacionRecepcionPaqueteFactura', Mockery::any(), Mockery::subset(['codigoRecepcion' => 'RECEPCION']), $version)->andReturn($this->respuesta(901), $observacion, $rechazoInicial ? $this->respuesta(908) : $observacion);
        $this->assertDatabaseCount('eventos_significativos', 0);
        $this->assertDatabaseCount('cufds', 1);
        if ($rechazoInicial) {
            $this->putJson($url, $config + ['modalidad' => 'ONLINE'])->assertOk();
            $this->assertDatabaseCount('eventos_significativos', 0);
            $this->assertDatabaseCount('cufds', 1);
        }
        $this->postJson(route('evento_significativo.ajaxListado'))->assertOk()
            ->assertJsonPath('listado', fn (string $html): bool => str_contains($html, '2 pendientes') && str_contains($html, 'data-inicio="2026-12-10 12:00:10"'));
        $this->postJson(route('evento_significativo.guardar'), [
            'registrar' => 1, 'siat_evento_significativo_id' => 5, 'cufd_evento_id' => 1,
            'descripcion' => 'Corte de internet', 'fecha_ini_evento' => '2026-12-10T12:00:10.000', 'fecha_fin_evento' => '2026-12-10T12:01:10',
        ])->assertStatus($rechazoInicial ? 502 : 200);
        if ($rechazoInicial) {
            $this->assertDatabaseHas('eventos_significativos', ['estado' => 'borrador', 'cufd_activo_id' => 2]);
            $this->assertSame(2, Factura::where('estado_siat', 'pendiente_envio')->count());
            $this->postJson(route('evento_significativo.registrar', 1))->assertOk();
        }
        $this->assertDatabaseHas('facturas', ['estado_siat' => 'pendiente_validacion', 'codigo_recepcion_paquete' => 'RECEPCION']);
        $this->postJson(route('evento_significativo.registrar', [1, 'reenviar' => 1]))->assertConflict();
        $this->assertFalse((bool) $pendiente->fresh()->excepcion);
        $this->assertStringContainsString('<codigoExcepcion>0</codigoExcepcion>', $pendiente->fresh()->xml_fiscal);
        $this->postJson(route('evento_significativo.ajaxListado'))->assertOk()->assertJsonPath('listado', fn (string $html): bool => str_contains($html, 'Consultar validación'));
        $this->postJson(route('evento_significativo.registrar', 1))->assertOk();
        $html = $this->postJson(route('evento_significativo.ajaxListado'))->assertOk()->json('listado');
        $this->assertStringContainsString('Ver motivos', $html);
        $this->assertStringContainsString('Archivo 0', $html);
        $this->assertStringContainsString('NIT inválido', $html);
        $this->assertSame(count($mensajes), substr_count($html, 'Código 1037'));
        $this->assertStringContainsString('Consultar y reenviar', $html);
        $this->assertStringContainsString('reenviar=1', $html);
        if (! $rechazoInicial) {
            $pendiente->refresh();
            $pendiente->update(['xml_fiscal' => str_replace('<codigoExcepcion>0</codigoExcepcion>', '<codigoExcepcion>1</codigoExcepcion>', $pendiente->xml_fiscal)]);
            $xmlPorCuf = Factura::pluck('xml_fiscal', 'cuf');
            $nueva = $this->respuesta(901);
            $nueva['resultado']['RespuestaServicioFacturacion']['codigoRecepcion'] = 'NUEVA';
            $this->transporte->shouldReceive('ejecutar')->once()->with('recepcionPaqueteFactura', Mockery::any(), Mockery::on(function (array $solicitud) use ($xmlPorCuf): bool {
                $archivo = gzdecode($solicitud['archivo']);
                foreach ($xmlPorCuf as $cuf => $xml) {
                    $this->assertStringContainsString($cuf.'.xml', $archivo);
                    $this->assertStringContainsString($xml, $archivo);
                }
                $this->assertSame(hash('sha256', $solicitud['archivo']), $solicitud['hashArchivo']);
                $this->assertSame('123', $solicitud['codigoEvento']);

                return true;
            }), $version)->andReturn($nueva);
            $this->transporte->shouldReceive('ejecutar')->once()->with('validacionRecepcionPaqueteFactura', Mockery::any(), Mockery::subset(['codigoRecepcion' => 'NUEVA']), $version)->andReturn($this->respuesta(908));
        }
        $this->postJson(route('evento_significativo.registrar', [1, 'reenviar' => 1]))->assertOk();
        $this->assertSame($rechazoInicial ? 'RECEPCION' : 'NUEVA', $pendiente->fresh()->codigo_recepcion_paquete);
        $this->assertSame($pendiente->xml_fiscal, $pendiente->fresh()->xml_fiscal);
        $this->assertFalse((bool) $pendiente->fresh()->excepcion);
        $this->assertSame(2, Factura::where('estado_siat', 'aceptada')->count());
        $this->putJson($url, $config + ['modalidad' => 'ONLINE'])->assertOk();
        $this->assertDatabaseCount('cufds', 2);
    }

    public function test_offline_genera_sin_red_y_envia_paquete_sin_duplicarlo(): void
    {
        $datos = array_merge($this->datos(), ['tipo_facturacion' => 'offline', 'fecha_emision_offLine' => now('America/La_Paz')->format('Y-m-d'), 'hora_emision_offLine' => now('America/La_Paz')->subMinute()->format('H:i'), 'cufd_offLine' => 1, 'uso_cafc' => 'Si', 'numero_factura_cafc' => 55]);
        $this->postJson('/parqueo/cobros/1/confirmar', $datos)->assertOk()->assertJsonPath('data.estado_siat', 'pendiente_envio');
        $factura = Factura::firstOrFail();
        $this->assertSame(55, (int) $factura->numero_fiscal);
        $this->assertSame('55', $factura->numero);
        $this->assertStringContainsString('<cafc>CAFC-PRUEBA</cafc>', $factura->xml_fiscal);
        $this->transporte->shouldReceive('ejecutar')->once()->withArgs(function ($metodo, $nombre, $solicitud): bool {
            if ($metodo !== 'recepcionPaqueteFactura') {
                return false;
            }
            $this->assertSame(2, $solicitud['codigoEmision']);
            $this->assertSame('EVENTO', $solicitud['codigoEvento']);
            $this->assertSame(hash('sha256', $solicitud['archivo']), $solicitud['hashArchivo']);
            $this->assertStringContainsString('facturaComputarizadaCompraVenta', gzdecode($solicitud['archivo']));

            return true;
        })->andReturn($this->respuesta(901));
        $this->transporte->shouldReceive('ejecutar')->twice()->with('validacionRecepcionPaqueteFactura', Mockery::any(), Mockery::any(), 'V2')->andReturn($this->respuesta(901), $this->respuesta(908));
        $servicio = app(FacturaOfflineService::class);
        $this->assertSame('pendiente_validacion', $servicio->enviar($factura->id, 'EVENTO')->estado_siat);
        $this->assertSame('aceptada', $servicio->enviar($factura->id, 'EVENTO')->estado_siat);
        $this->assertSame('aceptada', $servicio->enviar($factura->id, 'EVENTO')->estado_siat);
    }

    public function test_cufd_otro_ambiente_se_rechaza_sin_escrituras(): void
    {
        DB::table('cufds')->update(['codigo_ambiente' => 1]);
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertStatus(422);
        $this->assertDatabaseCount('facturas', 0);
        $this->assertSame('activo', $this->recepcion->fresh()->estado);
    }

    public function test_calculo_offline_no_necesita_conexion_siat(): void
    {
        $siat = Mockery::mock(SiatController::class);
        $siat->shouldNotReceive('verificarComunicacion');
        $siat->shouldNotReceive('verificarConeccion');
        $this->app->instance(SiatController::class, $siat);
        $this->getJson('/parqueo/cobros/1/calcular?tipo_facturacion=offline')->assertOk()
            ->assertJsonPath('data.monto_total', 100)->assertJsonCount(1, 'data.facturacion.cufdsOffline');
    }

    public function test_error_local_despues_de_aceptacion_se_recupera_sin_reemitir(): void
    {
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $servicio = Mockery::mock(FacturaService::class, [app(RecepcionService::class), app(TarifarioService::class)])->makePartial();
        $servicio->shouldReceive('generarFacturaDelCobro')->once()->andThrow(new \RuntimeException('Fallo de persistencia'));
        $this->app->instance(FacturaService::class, $servicio);
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertStatus(422);
        $this->assertDatabaseCount('facturas', 0);
        $this->assertSame('activo', $this->recepcion->fresh()->estado);
        $this->app->forgetInstance(FacturaService::class);
        DB::table('tarifarios')->update(['estado' => false]);
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertOk();
        $this->assertDatabaseCount('facturas', 1);
    }

    public function test_nit_no_se_puede_omitir_desde_el_cliente(): void
    {
        SiatTipoDocumentoIdentidad::factory()->create(['tipo_clasificador' => '5']);
        DB::table('url_apis_servicios_siat')->insert(['nombre' => 'url_facturacionCodigos', 'ambiente' => 2, 'modalidad' => 2, 'version' => 'V2', 'url_servicio' => 'https://example.test/codigos']);
        $siat = Mockery::mock(SiatController::class);
        $siat->shouldReceive('verificarNit')->once()->andReturn(json_encode(['estado' => 'success', 'resultado' => ['RespuestaVerificarNit' => ['transaccion' => false, 'mensajesList' => ['codigo' => 994]]]]));
        $this->app->instance(SiatController::class, $siat);
        $datos = array_merge($this->datos(), ['tipo_documento' => 5]);
        $this->postJson('/parqueo/cobros/1/confirmar', $datos)->assertStatus(422);
        $this->assertDatabaseCount('facturas', 0);
        $this->assertSame('activo', $this->recepcion->fresh()->estado);
    }

    public function test_catalogos_de_homologacion_se_filtran_por_punto_de_venta(): void
    {
        DB::table('depende_actividades')->insert([
            ['sucursal_id' => 1, 'punto_venta_id' => 1, 'codigo_ambiente' => 2, 'codigo_caeb' => '522000', 'descripcion' => 'Estacionamiento'],
            ['sucursal_id' => 1, 'punto_venta_id' => 1, 'codigo_ambiente' => 1, 'codigo_caeb' => '999999', 'descripcion' => 'Otro ambiente'],
        ]);
        DB::table('producto_servicios')->insert(['sucursal_id' => 1, 'punto_venta_id' => 1, 'codigo_ambiente' => 1, 'codigo_actividad' => '999999', 'codigo_producto' => '99999']);
        $respuesta = app(ConfiguracionParqueoController::class)->show()->getData(true);
        $this->assertCount(1, $respuesta['catalogos']['actividades']);
        $this->assertSame('522000', $respuesta['catalogos']['actividades'][0]['codigo_caeb']);
        $this->assertCount(1, $respuesta['catalogos']['servicios']);
        $this->assertSame('67110', $respuesta['catalogos']['servicios'][0]['codigo_producto']);
    }

    public function test_no_permite_un_servicio_de_otra_actividad_al_guardar(): void
    {
        DB::table('depende_actividades')->insert(['sucursal_id' => 1, 'punto_venta_id' => 1, 'codigo_ambiente' => 2, 'codigo_caeb' => '522000', 'descripcion' => 'Estacionamiento']);
        SiatUnidadMedida::factory()->create(['codigo_clasificador' => '58']);
        $datos = ['nombre_comercial' => 'Parqueo', 'modalidad' => 'ONLINE', 'moneda' => 'BOB', 'simbolo_moneda' => 'Bs', 'estado' => 1,
            'actividad_economica_siat' => '522000', 'producto_siat' => '67110', 'unidad_medida_siat' => 58];
        $solicitud = ConfiguracionParqueoRequest::create('/', 'PUT', $datos);
        $solicitud->setUserResolver(fn (): Usuario => auth()->user());
        $this->assertTrue(Validator::make($datos, $solicitud->rules())->passes());
        DB::table('producto_servicios')->update(['codigo_actividad' => '999999']);
        $this->assertTrue(Validator::make($datos, $solicitud->rules())->errors()->has('producto_siat'));
    }

    private function habilitarSincronizacionCatalogos(): void
    {
        $permiso = DB::table('permisos')->insertGetId(['nombre' => 'Configurar', 'slug' => 'gestionar_configuracion', 'modulo' => 'configuracion']);
        DB::table('rol_permiso')->insert(['rol_id' => 1, 'permiso_id' => $permiso, 'usuario_asignador_id' => 1]);
        DB::table('punto_ventas')->where('id', 1)->update(['codigo_ambiente' => 2]);
        DB::table('url_apis_servicios_siat')->insert(['nombre' => 'url_facturacionSincronizacion', 'ambiente' => 2, 'modalidad' => 2, 'version' => 'V2', 'url_servicio' => 'https://example.test/sincronizacion']);
    }

    public function test_sincroniza_actividades_del_punto_elegido_y_devuelve_listado_actualizado(): void
    {
        $this->habilitarSincronizacionCatalogos();
        $siat = Mockery::mock(SiatController::class);
        $siat->shouldReceive('sincronizarCatalogoPuntoVenta')->twice()->withArgs(function (string $operacion, string $header, string $url, array $solicitud): bool {
            $this->assertSame('sincronizarActividades', $operacion);
            $this->assertSame('CUIS', $solicitud['cuis']);
            $this->assertSame('0', $solicitud['codigoPuntoVenta']);

            return true;
        })->andReturn(
            ['RespuestaListaActividades' => ['transaccion' => true, 'listaActividades' => [
                ['codigoCaeb' => '522000', 'descripcion' => 'Estacionamiento', 'tipoActividad' => 'P'],
                ['codigoCaeb' => '999999', 'descripcion' => 'Actividad anterior', 'tipoActividad' => 'S'],
            ]]],
            ['RespuestaListaActividades' => ['transaccion' => true, 'listaActividades' => ['codigoCaeb' => '522000', 'descripcion' => 'Estacionamiento actualizado', 'tipoActividad' => 'P']]]
        );
        $this->app->instance(SiatController::class, $siat);
        $url = '/sucursal/puntos-venta/1/catalogos/actividades/sincronizar';
        $respuesta = $this->postJson($url)->assertOk();
        $this->assertStringContainsString('Estacionamiento', $respuesta->json('listado'));
        $respuesta = $this->postJson($url)->assertOk();
        $this->assertStringContainsString('Estacionamiento actualizado', $respuesta->json('listado'));
        $this->assertStringNotContainsString('Actividad anterior', $respuesta->json('listado'));
        $this->assertDatabaseCount('depende_actividades', 2);
        $this->assertSame(1, DB::table('depende_actividades')->whereNull('deleted_at')->count());
    }

    public function test_sincroniza_producto_individual_y_no_modifica_otro_ambiente(): void
    {
        $this->habilitarSincronizacionCatalogos();
        DB::table('producto_servicios')->insert(['sucursal_id' => 1, 'punto_venta_id' => 1, 'codigo_ambiente' => 1, 'codigo_actividad' => '522000', 'codigo_producto' => '67110', 'descripcion_producto' => 'Producción']);
        $siat = Mockery::mock(SiatController::class);
        $siat->shouldReceive('sincronizarCatalogoPuntoVenta')->once()->with('sincronizarListaProductosServicios', Mockery::any(), Mockery::any(), Mockery::any())
            ->andReturn(['RespuestaListaProductos' => ['transaccion' => true, 'listaCodigos' => ['codigoActividad' => '522000', 'codigoProducto' => '67110', 'descripcionProducto' => 'Servicio de parqueo']]]);
        $this->app->instance(SiatController::class, $siat);
        $respuesta = $this->postJson('/sucursal/puntos-venta/1/catalogos/productos/sincronizar')->assertOk();
        $this->assertStringContainsString('Servicio de parqueo', $respuesta->json('listado'));
        $this->assertDatabaseCount('producto_servicios', 2);
        $this->assertDatabaseHas('producto_servicios', ['codigo_ambiente' => 1, 'descripcion_producto' => 'Producción', 'deleted_at' => null]);
    }

    public function test_error_siat_conserva_catalogo_y_sin_cuis_no_consulta(): void
    {
        $this->habilitarSincronizacionCatalogos();
        $siat = Mockery::mock(SiatController::class);
        $siat->shouldReceive('sincronizarCatalogoPuntoVenta')->once()->andThrow(new \RuntimeException('Sin conexión'));
        $this->app->instance(SiatController::class, $siat);
        $url = '/sucursal/puntos-venta/1/catalogos/productos/sincronizar';
        $this->postJson($url)->assertStatus(502);
        $this->assertDatabaseHas('producto_servicios', ['codigo_producto' => '67110', 'deleted_at' => null]);
        DB::table('cuis')->update(['fechaVigencia' => now()->subDay()]);
        $this->postJson($url)->assertStatus(422);
        $this->assertDatabaseCount('producto_servicios', 1);
    }

    public function test_catalogos_requieren_permiso_de_configuracion(): void
    {
        $this->getJson('/sucursal/puntos-venta/1/catalogos/productos')->assertForbidden();
        $this->postJson('/sucursal/puntos-venta/1/catalogos/actividades/sincronizar')->assertForbidden();
    }

    public function test_catalogo_siat_incompleto_no_reemplaza_los_registros(): void
    {
        $this->habilitarSincronizacionCatalogos();
        $siat = Mockery::mock(SiatController::class);
        $siat->shouldReceive('sincronizarCatalogoPuntoVenta')->once()->andReturn([
            'RespuestaListaProductos' => ['transaccion' => true, 'listaCodigos' => [['codigoProducto' => '67110']]],
        ]);
        $this->app->instance(SiatController::class, $siat);
        $this->postJson('/sucursal/puntos-venta/1/catalogos/productos/sincronizar')->assertStatus(502);
        $this->assertDatabaseHas('producto_servicios', ['codigo_producto' => '67110', 'deleted_at' => null]);
        $this->assertDatabaseCount('producto_servicios', 1);
    }

    public function test_emite_con_el_codigo_del_metodo_siat_seleccionado(): void
    {
        SiatTipoMetodoPago::factory()->create(['tipo_clasificador' => '7', 'descripcion' => 'TRANSFERENCIA BANCARIA']);
        $this->transporte->shouldReceive('ejecutar')->once()->withArgs(function (string $metodo, string $nombre, array $solicitud): bool {
            $this->assertStringContainsString('<codigoMetodoPago>7</codigoMetodoPago>', gzdecode($solicitud['archivo']));

            return true;
        })->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', array_merge($this->datos(), ['metodo_pago' => '7']))->assertOk();
        $this->assertDatabaseHas('facturas', ['codigo_metodo_pago' => 7, 'metodo_pago' => 'TRANSFERENCIA BANCARIA']);
    }

    public function test_rechaza_metodos_no_sincronizados_y_exige_tarjeta_segun_el_catalogo(): void
    {
        $this->postJson('/parqueo/cobros/1/confirmar', array_merge($this->datos(), ['metodo_pago' => '99999']))
            ->assertStatus(422)->assertJsonValidationErrors('metodo_pago');
        SiatTipoMetodoPago::factory()->create(['tipo_clasificador' => '2', 'descripcion' => 'TARJETA']);
        $this->postJson('/parqueo/cobros/1/confirmar', array_merge($this->datos(), ['metodo_pago' => '2']))
            ->assertStatus(422)->assertJsonValidationErrors('numero_tarjeta');
        $this->assertDatabaseCount('facturas', 0);
    }

    public function test_impresion_v2_usa_xml_original_y_muestra_carta_rollo_y_qr(): void
    {
        $this->recepcion->update(['fecha_hora_ingreso' => now()->subMinutes(176)]);
        DB::table('tarifarios')->update(['desde_minutos' => 60, 'hasta_minutos' => 180]);
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $respuesta = $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertOk();
        $this->assertStringEndsWith('/imprimir/rollo', $respuesta->json('data.impresion_rollo'));
        DB::table('url_apis_servicios_siat')->insert(['nombre' => 'url_verificacion_factura', 'ambiente' => 2, 'url_servicio' => 'https://example.test/verificar']);
        config(['control.VERSION' => 'V3', 'control.AMBIENTE' => 1]);
        DB::table('facturas')->update(['monto_total' => 999]);
        $datos = app(ImpresionFacturaService::class)->datos(Factura::firstOrFail());
        $this->assertSame('V2', $datos['version']);
        $this->assertEquals(1, $datos['detalles'][0]['cantidad']);
        $this->assertEquals(100, $datos['detalles'][0]['precioUnitario']);
        $this->assertEquals(100, $datos['detalles'][0]['subTotal']);
        $this->assertSame(100.0, $datos['total']);
        $this->assertStringContainsString('nit=123456789', $datos['verificacion']);
        $this->assertStringContainsString('numero=1', $datos['verificacion']);
        $this->get('/parqueo/facturas/1/verificar')->assertRedirect($datos['verificacion']);
        $this->assertStringContainsString('<svg', base64_decode(substr($datos['qr'], strlen('data:image/svg+xml;base64,'))));
        foreach (['carta', 'rollo'] as $formato) {
            $this->get('/parqueo/facturas/1/imprimir/'.$formato)->assertOk()
                ->assertSee('formato-'.$formato, false)->assertSee('Totales V2')->assertDontSee('IVA (13%)')
                ->assertSee('1-3 HORAS')->assertSee('100.00')->assertDontSee('999.00')->assertSee('data:image/svg+xml;base64,', false)
                ->assertSee('Flores &amp; Hijos', false)->assertDontSee('DOCUMENTO DE PRUEBA')->assertDontSee('SIN VALIDEZ FISCAL');
        }
        $this->get('/parqueo/facturas/1/imprimir/pdf')->assertNotFound();
    }

    public function test_impresion_v3_incluye_precio_neto_e_iva_en_todos_los_formatos(): void
    {
        config(['control.VERSION' => 'V3']);
        DB::table('tarifarios')->update(['precio' => 8]);
        foreach (['cufds', 'cuis', 'url_apis_servicios_siat'] as $tabla) {
            DB::table($tabla)->update(['version' => 'V3']);
        }
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertOk();
        config(['control.VERSION' => 'V2']);
        foreach (['carta', 'rollo', 'oficio'] as $formato) {
            $this->get('/parqueo/facturas/1/imprimir/'.$formato)->assertOk()->assertSee('Totales V3')
                ->assertSee('href="http://infinitassoluciones.net"', false)
                ->assertSee('Desarrollado por Infinitas Soluciones')
                ->assertDontSee('ANULADO')
                ->assertSee('SUBTOTAL NETO')->assertSee('TOTAL PRECIO NETO')->assertSee('IVA (13%)')->assertSee('7.08')->assertSee('0.92')->assertSee('8.00');
        }
    }

    public function test_impresion_legacy_es_comprobante_interno_y_exige_autenticacion(): void
    {
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertOk();
        DB::table('facturas')->update(['xml_fiscal' => null, 'version' => null]);
        $this->get('/parqueo/facturas/1/imprimir/rollo')->assertOk()->assertSee('COMPROBANTE INTERNO')->assertSee('SIN VALIDEZ FISCAL')->assertDontSee('CÓDIGO DE AUTORIZACIÓN');
        auth()->logout();
        $this->get('/parqueo/facturas/1/imprimir/carta')->assertRedirect('/login');
    }

    public function test_impresion_rechaza_xml_invalido(): void
    {
        $this->transporte->shouldReceive('ejecutar')->once()->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertOk();
        DB::table('facturas')->update(['xml_fiscal' => '<factura><cabecera>']);
        $this->get('/parqueo/facturas/1/imprimir/carta')->assertStatus(422);
    }

    private function emitirFacturaParaAnular(): Factura
    {
        SiatMotivoAnulacion::factory()->create(['tipo_clasificador' => '1', 'descripcion' => 'Factura mal emitida']);
        $this->transporte->shouldReceive('ejecutar')->once()->with('recepcionFactura', Mockery::any(), Mockery::any(), 'V2')->andReturn($this->respuesta(908));
        $this->postJson('/parqueo/cobros/1/confirmar', $this->datos())->assertOk();

        return Factura::firstOrFail();
    }

    public function test_anula_y_revierte_solo_con_confirmacion_siat_y_conserva_xml_y_salida(): void
    {
        $factura = $this->emitirFacturaParaAnular();
        $this->getJson('/parqueo/facturas/motivos-anulacion')->assertOk()->assertJsonPath('motivos.0.tipo_clasificador', '1');
        $this->transporte->shouldReceive('ejecutar')->once()->withArgs(function (string $metodo, string $solicitud, array $parametros, string $version) use ($factura): bool {
            $this->assertSame('pagada', $factura->fresh()->estado);

            return $metodo === 'anulacionFactura' && $parametros['codigoMotivo'] === 1 && $parametros['cuf'] === $factura->cuf && $version === 'V2';
        })->andReturn($this->respuesta(905));
        $this->postJson('/parqueo/facturas/1/anular', ['motivo' => 1])->assertOk()->assertJsonPath('data.estado', 'anulada');
        $anulada = $factura->fresh();
        $this->assertSame('pagada', $anulada->estado_antes_anulacion);
        $this->assertNotNull($anulada->fecha_anulacion);
        $this->assertSame(1, (int) $anulada->usuario_anulacion_id);
        $this->assertTrue($anulada->puedeRevertirAnulacion());
        foreach (['rollo', 'oficio', 'carta'] as $formato) {
            $this->get('/parqueo/facturas/1/imprimir/'.$formato)->assertOk()
                ->assertSee('<div class="marca-anulacion">ANULADO</div>', false);
        }
        config(['control.VERSION' => 'V3']);
        $this->transporte->shouldReceive('ejecutar')->once()->withArgs(fn (string $metodo, string $solicitud, array $parametros, string $version): bool => $metodo === 'reversionAnulacionFactura' && ! isset($parametros['codigoMotivo']) && $version === 'V2')->andReturn($this->respuesta(907));
        $this->postJson('/parqueo/facturas/1/revertir')->assertOk()->assertJsonPath('data.estado', 'pagada');
        $revertida = $factura->fresh();
        $this->get('/parqueo/facturas/1/imprimir/rollo')->assertOk()->assertDontSee('ANULADO');
        $this->assertNotNull($revertida->fecha_reversion);
        $this->assertFalse($revertida->puedeAnular());
        $this->assertFalse($revertida->puedeRevertirAnulacion());
        $this->assertSame($factura->xml_fiscal, $revertida->xml_fiscal);
        $this->assertSame($factura->cuf, $revertida->cuf);
        $this->assertSame('finalizado', $this->recepcion->fresh()->estado);
        $this->postJson('/parqueo/facturas/1/revertir')->assertStatus(422);
        $this->postJson('/parqueo/facturas/1/anular', ['motivo' => 1])->assertStatus(422);
    }

    public function test_rechazo_de_anulacion_no_modifica_estado_local(): void
    {
        $factura = $this->emitirFacturaParaAnular();
        $this->transporte->shouldReceive('ejecutar')->once()->with('anulacionFactura', Mockery::any(), Mockery::any(), 'V2')->andReturn($this->respuesta(934, false));
        $this->postJson('/parqueo/facturas/1/anular', ['motivo' => 1])->assertStatus(422);
        $actual = $factura->fresh();
        $this->assertSame('pagada', $actual->estado);
        $this->assertSame('aceptada', $actual->estado_siat);
        $this->assertNull($actual->fecha_anulacion);
        $this->assertSame($factura->respuesta_siat, $actual->respuesta_siat);
    }

    public function test_timeout_de_anulacion_consulta_estado_antes_de_actualizar(): void
    {
        $factura = $this->emitirFacturaParaAnular();
        $this->transporte->shouldReceive('ejecutar')->once()->with('anulacionFactura', Mockery::any(), Mockery::any(), 'V2')->andThrow(new \RuntimeException('Timeout'));
        $this->postJson('/parqueo/facturas/1/anular', ['motivo' => 1])->assertStatus(422);
        $this->assertSame('pagada', $factura->fresh()->estado);
        $this->transporte->shouldReceive('ejecutar')->once()->with('verificacionEstadoFactura', Mockery::any(), Mockery::any(), 'V2')->andReturn($this->respuesta(905));
        $this->postJson('/parqueo/facturas/1/anular', ['motivo' => 1])->assertOk();
        $this->assertSame('anulada', $factura->fresh()->estado);
    }

    public function test_reversion_rechazada_conserva_la_anulacion(): void
    {
        $factura = $this->emitirFacturaParaAnular();
        $this->transporte->shouldReceive('ejecutar')->once()->with('anulacionFactura', Mockery::any(), Mockery::any(), 'V2')->andReturn($this->respuesta(905));
        $this->postJson('/parqueo/facturas/1/anular', ['motivo' => 1])->assertOk();
        $this->transporte->shouldReceive('ejecutar')->once()->with('reversionAnulacionFactura', Mockery::any(), Mockery::any(), 'V2')->andReturn($this->respuesta(934, false));
        $this->postJson('/parqueo/facturas/1/revertir')->assertStatus(422);
        $this->assertSame('anulada', $factura->fresh()->estado);
        $this->assertNull($factura->fresh()->fecha_reversion);
    }

    public function test_motivo_no_sincronizado_y_factura_offline_pendiente_no_se_anulan(): void
    {
        $factura = $this->emitirFacturaParaAnular();
        $this->postJson('/parqueo/facturas/1/anular', ['motivo' => 99999])->assertStatus(422)->assertJsonValidationErrors('motivo');
        $factura->forceFill(['estado_siat' => 'pendiente_envio', 'tipo_facturacion' => 'offline'])->save();
        $this->postJson('/parqueo/facturas/1/anular', ['motivo' => 1])->assertStatus(422);
        $this->assertSame('pagada', $factura->fresh()->estado);
        auth()->logout();
        $this->postJson('/parqueo/facturas/1/anular', ['motivo' => 1])->assertUnauthorized();
    }
}
