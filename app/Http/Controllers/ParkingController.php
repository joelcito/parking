<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ParkingController extends Controller
{
    public function index(string $module = 'recepcion'): View
    {
        $modules = collect(config('parqueo.navigation'))->collapse();

        abort_unless($modules->has($module), 404);

        return view($module.'.listado', [
            'module' => $module,
            'title' => $modules->get($module),
        ]);
    }
}
