<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;                  // ✅ importar Auth
use App\Http\Requests\Auth\LoginRequest;             // ✅ tu FormRequest

class AuthController extends Controller
{
    // Mostrar el formulario de login
    public function showLoginForm()
    {
        // Pon aquí la vista de tu formulario (login.blade.php o index.blade.php)
        return view('admin.login'); // o 'index' si así se llama tu vista
    }

    // Procesar el intento de login
    public function login(LoginRequest $request)      // ✅ usar LoginRequest
    {
        try {
            // Valida y autentica (maneja "remember" si viene en el form)
            $request->authenticate();

            // Previene fijación de sesión
            $request->session()->regenerate();

            // Redirección según rol (elige UNA de las dos opciones)

            // Opción A: solo admin (como dijiste)
            if (Auth::user()->hasRole('admin')) {
                return redirect()->intended(route('dashboard'));
            }

            // Opción B: si también quieres soportar 'Vendedor' (quítalo si no lo usas)
            // if (Auth::user()->hasRole('Vendedor')) {
            //     return redirect()->route('ventas.index');
            // }

            // Si no coincide ningún rol, envíalo al dashboard por defecto
            return redirect()->intended(route('dashboard'));
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withErrors($e->errors())->onlyInput('email');
        }
    }

    // Cerrar sesión
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
