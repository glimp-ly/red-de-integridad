<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use App\Services\CPanelService;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('created_at', 'desc')->paginate(6);
        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // Verificar si el correo ya existe en cPanel antes de crear
        $cpanelMessage = '';
        if ($request->has('create_corporate_email')) {
            $cpanel = new CPanelService();
            $existsResult = $cpanel->emailExists($request->email);
            
            if ($existsResult['exists']) {
                return back()->withInput()->withErrors([
                    'email' => 'Este correo ya existe en cPanel. Por favor usa otro correo.'
                ]);
            }
        }

        // Crear usuario en la base de datos
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // Asignar rol admin
        $user->assignRole('admin');

        // CREAR CORREO EN CPANEL
        if ($request->has('create_corporate_email') && $request->filled('password')) {
            $cpanel = new CPanelService();
            $result = $cpanel->createEmailAccount($request->email, $request->password);

            if ($result['success']) {
                $cpanelMessage = ' Y correo corporativo creado exitosamente en cPanel.';
            } else {
                $cpanelMessage = ' Pero hubo un error creando el correo: ' . $result['message'];
            }
        }

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuario creado correctamente.' . $cpanelMessage);
    }

    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        $data = [
            'name' => $request->name,
            'email' => $request->email,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        // Intentar eliminar el correo en cPanel
        $cpanelMessage = '';
        $cpanel = new CPanelService();
        $result = $cpanel->deleteEmailAccount($user->email);

        if ($result['success']) {
            $cpanelMessage = ' El correo corporativo también fue eliminado de cPanel.';
        } else {
            // Si falla la eliminación del correo, igual eliminamos el usuario pero avisamos
            $cpanelMessage = ' Nota: ' . $result['message'];
        }

        $user->delete();
        return redirect()->route('admin.users.index')->with('success', 'Usuario eliminado correctamente.' . $cpanelMessage);
    }
}
