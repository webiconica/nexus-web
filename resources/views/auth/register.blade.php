<x-guest-layout>
    <x-slot name="title">Crear Cuenta</x-slot>

    <div class="mb-6">
        <h2 class="text-2xl font-black text-slate-900">Crea tu cuenta en Webicónica</h2>
        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
            Verifica tu correo electrónico y construye hasta <strong>2 sitios web de prueba sin costo</strong> antes de elegir tu plan y conectar tu dominio.
        </p>
    </div>

    @if(session('error'))
        <div class="mb-4 bg-rose-50 border border-rose-200 text-rose-800 px-3.5 py-2.5 rounded-xl text-xs font-medium">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-4" x-data="{ showPass: false }">
        @csrf

        <!-- Nombre completo -->
        <div>
            <label for="name" class="block text-xs font-bold text-slate-700 mb-1">Tu nombre</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-xs">
                    <i class="fa-regular fa-user"></i>
                </span>
                <input id="name"
                       type="text"
                       name="name"
                       value="{{ old('name') }}"
                       required
                       autofocus
                       autocomplete="name"
                       placeholder="Ej. Carlos Mendoza"
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
            </div>
            @error('name')
                <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
            @enderror
        </div>

        <!-- Correo electrónico -->
        <div>
            <label for="email" class="block text-xs font-bold text-slate-700 mb-1">Correo electrónico</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 text-xs">
                    <i class="fa-regular fa-envelope"></i>
                </span>
                <input id="email"
                       type="email"
                       name="email"
                       value="{{ old('email') }}"
                       required
                       autocomplete="username"
                       placeholder="carlos@tuempresa.com"
                       class="w-full pl-10 pr-4 py-2.5 rounded-xl border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
            </div>
            <p class="mt-1 text-[11px] text-slate-400">
                Te enviaremos un enlace de confirmación antes de entrar a tu panel.
            </p>
            @error('email')
                <p class="mt-1 text-xs text-rose-600 font-medium">{{ $message }}</p>
            @enderror
        </div>

        <!-- Contraseña y Confirmación -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 mb-1">Contraseña</label>
                <div class="relative">
                    <input id="password"
                           :type="showPass ? 'text' : 'password'"
                           name="password"
                           required
                           autocomplete="new-password"
                           placeholder="Mín. 8 caracteres"
                           class="w-full px-3.5 py-2.5 rounded-xl border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                </div>
            </div>

            <div>
                <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-1">Confirmar</label>
                <div class="relative">
                    <input id="password_confirmation"
                           :type="showPass ? 'text' : 'password'"
                           name="password_confirmation"
                           required
                           autocomplete="new-password"
                           placeholder="Repetir clave"
                           class="w-full pr-9 pl-3.5 py-2.5 rounded-xl border-slate-300 text-sm focus:border-indigo-600 focus:ring-indigo-600">
                    <button type="button"
                            @click="showPass = !showPass"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 text-xs">
                        <i class="fa-regular" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                    </button>
                </div>
            </div>
        </div>
        @error('password')
            <p class="text-xs text-rose-600 font-medium">{{ $message }}</p>
        @enderror

        <!-- Cloudflare Turnstile (si está configurado en .env) -->
        @if(env('TURNSTILE_SITE_KEY'))
            <div class="pt-1 flex justify-center">
                <div class="cf-turnstile" data-sitekey="{{ env('TURNSTILE_SITE_KEY') }}"></div>
            </div>
        @endif

        <button type="submit"
                class="w-full py-3 px-4 rounded-xl bg-[#1A0B5E] hover:bg-indigo-900 text-white font-bold text-sm shadow-md shadow-indigo-900/15 transition flex items-center justify-center gap-2">
            <span>Crear mi cuenta gratis</span>
            <i class="fa-solid fa-arrow-right text-xs"></i>
        </button>

        <p class="text-[11px] text-slate-400 text-center leading-relaxed">
            Sin tarjeta requerida al registrarte. Al continuar aceptas los términos de servicio y aviso de privacidad de Webicónica.
        </p>

        <div class="pt-3 border-t border-slate-100 text-center">
            <p class="text-xs text-slate-500">
                ¿Ya tienes una cuenta?
                <a href="{{ route('login') }}" class="font-bold text-indigo-600 hover:text-indigo-800">
                    Inicia sesión aquí
                </a>
            </p>
        </div>
    </form>
</x-guest-layout>