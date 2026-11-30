@extends('layouts.app')
@section('demo', 'true')

@section('page-actions')
    <button class="button primary" data-action="new-user">@include('partials.icon', ['name' => 'plus'])Nuevo usuario</button>
@endsection

@section('content')
    @include('partials.page-heading', ['heading' => 'Usuarios', 'description' => 'Equipo de trabajo y accesos al sistema.'])
    <section class="card">
        <div class="card-header">
            <div class="card-title">Usuarios del sistema</div>
        </div>
        <div class="table-wrap">
            <table data-datatable>
                <thead>
                    <tr>
                        <th>NOMBRE</th>
                        <th>CORREO</th>
                        <th>ROL</th>
                        <th>ESTADO</th>
                        <th>ACCIÓN</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="plate">Joel Flores</td>
                        <td>joel@parqueo.demo</td>
                        <td>Administrador</td>
                        <td>
                            <span class="badge ">Activo</span>
                        </td>
                        <td>
                            <button class="text-button" data-user="0">Editar</button>
                        </td>
                    </tr>
                    <tr>
                        <td class="plate">María García</td>
                        <td>maria@parqueo.demo</td>
                        <td>Recepcionista</td>
                        <td>
                            <span class="badge ">Activo</span>
                        </td>
                        <td>
                            <button class="text-button" data-user="1">Editar</button>
                        </td>
                    </tr>
                    <tr>
                        <td class="plate">Carlos Pérez</td>
                        <td>carlos@parqueo.demo</td>
                        <td>Cajero</td>
                        <td>
                            <span class="badge ">Activo</span>
                        </td>
                        <td>
                            <button class="text-button" data-user="2">Editar</button>
                        </td>
                    </tr>
                    <tr>
                        <td class="plate">Ana Rodríguez</td>
                        <td>ana@parqueo.demo</td>
                        <td>Supervisor</td>
                        <td>
                            <span class="badge gray">Inactivo</span>
                        </td>
                        <td>
                            <button class="text-button" data-user="3">Editar</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
@endsection

@section('modals')
    @include('usuarios.components.modal-user')
@endsection


