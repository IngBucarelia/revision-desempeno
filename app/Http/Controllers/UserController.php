<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Http\UploadedFile;
use Throwable;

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
        $validationData = $request->all();
        if ($request->hasFile('firma')) {
            $validationData['firma'] = $request->file('firma');
        }

        $validator = Validator::make($validationData, [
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
            'firma' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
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

        if ($request->hasFile('firma')) {
            $payload['firma'] = $this->replaceSignature(
                $usuario,
                $request->file('firma')
            );
        }

        $hadSignature = ! empty($usuario->firma);
        try {
            $usuario->update($payload);
        } catch (Throwable $exception) {
            if (isset($payload['firma']) && ! $hadSignature) {
                File::delete(public_path($payload['firma']));
            }
            throw $exception;
        }

        return redirect()
            ->route('usuarios.index')
            ->with('success', $request->hasFile('firma')
                ? 'Colaborador y firma actualizados correctamente.'
                : 'Colaborador actualizado correctamente.');
    }

    public function updateOwnSignature(Request $request): RedirectResponse
    {
        $usuario = Auth::user();

        $validated = $request->validate([
            'firma' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ], [
            'firma.required' => 'Selecciona una imagen de tu firma.',
            'firma.image' => 'La firma debe ser una imagen.',
            'firma.mimes' => 'La firma debe ser JPG o PNG.',
            'firma.max' => 'La firma no puede superar los 2 MB.',
        ]);

        $newSignature = $this->replaceSignature(
            $usuario,
            $validated['firma']
        );
        $hadSignature = ! empty($usuario->firma);

        try {
            $usuario->firma = $newSignature;
            $usuario->save();
        } catch (Throwable $exception) {
            if (! $hadSignature) {
                File::delete(public_path($newSignature));
            }
            throw $exception;
        }

        return back()->with('success', 'Firma reemplazada correctamente. Los documentos asociados a esta firma utilizarán la nueva imagen.');
    }

    private function replaceSignature(User $usuario, UploadedFile $file): string
    {
        $directory = public_path('storage/firmas');
        File::ensureDirectoryExists($directory);

        $existing = is_string($usuario->firma) ? str_replace('\\', '/', $usuario->firma) : '';
        $filename = null;

        if (str_starts_with($existing, 'storage/firmas/')) {
            $candidate = basename($existing);
            if ($candidate !== '' && $candidate !== '.' && $candidate !== '..') {
                $filename = $candidate;
            }
        }

        $filename ??= $file->hashName();
        $target = $directory . DIRECTORY_SEPARATOR . $filename;
        $contents = @file_get_contents($file->getRealPath());

        if ($contents === false || File::put($target, $contents) === false) {
            throw new \RuntimeException('No se pudo guardar la imagen de la firma.');
        }

        return 'storage/firmas/' . $filename;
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
            'firma.image' => 'La firma debe ser una imagen.',
            'firma.mimes' => 'La firma debe ser JPG o PNG.',
            'firma.max' => 'La firma no puede superar los 2 MB.',
        ];
    }
}
