<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/home';

    public function username(): string
    {
        return 'username';
    }

    protected function credentials(Request $request): array
    {
        $username = trim((string) $request->input('username'));

        return [
            'email' => strtolower($username) === 'admin'
                ? 'admin@parqueo.demo'
                : strtolower($username),
            'password' => $request->input('password'),
            'estado' => true,
        ];
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        return redirect()
            ->back()
            ->withInput($request->only('username'))
            ->withErrors([
                'username' => 'Credenciales incorrectas o usuario inactivo.',
            ]);
    }

    protected function authenticated(Request $request, $user)
    {
        if (!$user->estado) {
            Auth::logout();

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => 'Tu usuario está inactivo. Contacta al administrador.',
                ]);
        }
    }

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }
}
