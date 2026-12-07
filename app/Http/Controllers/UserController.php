<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

class UserController extends Controller
{
    public function index()
    {
        $usuarios = User::with('role')->orderBy('name')->get();
        $roles = Role::orderBy('id')->get();

        return view('usuarios.index', compact('usuarios', 'roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('create', [
            'name' => ['required', 'string', 'max:255'],
            'cedula' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role_id' => ['required', 'exists:roles,id'],
        ], $this->validationMessages());

        $user = User::create([
            'name' => trim($validated['name']),
            'cedula' => (int) $validated['cedula'],
            'email' => mb_strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role_id' => (int) $validated['role_id'],
        ]);

        event(new Registered($user));

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Colaborador creado correctamente.');
    }

    public function show($id)
    {
        $usuario = User::with('role')->findOrFail($id);

        return view('usuarios.show', compact('usuario'));
    }

    public function edit($id)
    {
        $usuario = User::findOrFail($id);
        $roles = Role::orderBy('id')->get();

        return view('usuarios.edit', compact('usuario', 'roles'));
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $usuario = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'cedula' => ['sometimes', 'required', 'integer', 'min:1', 'max:2147483647'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($usuario->id),
            ],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
        ], $this->validationMessages());

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator, 'edit')
                ->withInput()
                ->with('edit_user_id', $usuario->id);
        }

        $validated = $validator->validated();

        $payload = [
            'name' => trim($validated['name']),
            'email' => mb_strtolower(trim($validated['email'])),
            'role_id' => (int) $validated['role_id'],
        ];

        if (array_key_exists('cedula', $validated)) {
            $payload['cedula'] = (int) $validated['cedula'];
        }

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $usuario->update($payload);

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Colaborador actualizado correctamente.');
    }

    public function destroy($id): RedirectResponse
    {
        $usuario = User::findOrFail($id);

        if ((int) Auth::id() === (int) $usuario->id) {
            return redirect()
                ->route('usuarios.index')
                ->with('error', 'No puedes eliminar tu propio usuario mientras tienes la sesión activa.');
        }

        $usuario->delete();

        return redirect()
            ->route('usuarios.index')
            ->with('success', 'Colaborador eliminado correctamente.');
    }

    /**
     * Mensajes de validación en español para los formularios de colaboradores.
     *
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'name.required' => 'Ingresa el nombre completo del colaborador.',
            'cedula.required' => 'Ingresa el número de cédula.',
            'cedula.integer' => 'La cédula debe contener únicamente dígitos numéricos.',
            'cedula.min' => 'La cédula ingresada no es válida.',
            'cedula.max' => 'La cédula supera el límite numérico permitido.',
            'email.required' => 'Ingresa el correo institucional.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.unique' => 'Ya existe un colaborador registrado con ese correo.',
            'role_id.required' => 'Selecciona un rol o área para el colaborador.',
            'role_id.exists' => 'El rol seleccionado no es válido.',
            'password.required' => 'Ingresa una contraseña inicial.',
            'password.confirmed' => 'La confirmación de contraseña no coincide.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
        ];
    }
}
