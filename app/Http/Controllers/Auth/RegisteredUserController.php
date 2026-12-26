<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $this->verifyTurnstile($request);

        $user = User::create([
            'tenant_id' => null,
            'name'      => trim($validated['name']),
            'email'     => strtolower(trim($validated['email'])),
            'password'  => Hash::make($validated['password']),
        ]);

        $adminRole = Role::firstOrCreate(['name' => 'Admin']);
        $user->assignRole($adminRole);

        event(new Registered($user));

        Auth::login($user);

        // Exigir verificación de correo antes de acceder al panel
        return redirect()->route('verification.notice');
    }

    protected function verifyTurnstile(Request $request): void
    {
        $secretKey = env('TURNSTILE_SECRET_KEY');
        if (empty($secretKey)) {
            return;
        }

        $token = $request->input('cf-turnstile-response');
        if (empty($token)) {
            throw ValidationException::withMessages([
                'email' => 'Por favor completa la verificación de seguridad antes de continuar.',
            ]);
        }

        $response = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret'   => $secretKey,
            'response' => $token,
            'remoteip' => $request->ip(),
        ]);

        if (!$response->json('success')) {
            throw ValidationException::withMessages([
                'email' => 'La verificación de seguridad expiró o falló. Intenta de nuevo.',
            ]);
        }
    }
}