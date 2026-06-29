<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $dni = '';
    public string $phone = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],

            'dni' => [
                'required',
                'digits:8',
                'unique:users,dni',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:20',
            ],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                'unique:'.User::class,
            ],

            'password' => [
                'required',
                'string',
                'confirmed',
                Rules\Password::defaults(),
            ],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        event(new Registered(
            $user = User::create($validated)
        ));

        Auth::login($user);

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
};

?>

<div>
    <form wire:submit="register">

        <!-- Nombre -->
        <div>
            <x-input-label for="name" value="Nombre Completo" />

            <x-text-input
                id="name"
                wire:model="name"
                class="block mt-1 w-full"
                type="text"
                required
                autofocus
            />

            <x-input-error :messages="$errors->get('name')" class="mt-2"/>
        </div>

        <!-- DNI -->
        <div class="mt-4">
            <x-input-label for="dni" value="DNI" />

            <x-text-input
                id="dni"
                wire:model="dni"
                class="block mt-1 w-full"
                type="text"
                maxlength="8"
                required
            />

            <x-input-error :messages="$errors->get('dni')" class="mt-2"/>
        </div>

        <!-- Celular -->
        <div class="mt-4">
            <x-input-label for="phone" value="Celular" />

            <x-text-input
                id="phone"
                wire:model="phone"
                class="block mt-1 w-full"
                type="text"
            />

            <x-input-error :messages="$errors->get('phone')" class="mt-2"/>
        </div>

        <!-- Email -->
        <div class="mt-4">
            <x-input-label for="email" value="Correo electrónico" />

            <x-text-input
                id="email"
                wire:model="email"
                class="block mt-1 w-full"
                type="email"
                required
            />

            <x-input-error :messages="$errors->get('email')" class="mt-2"/>
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" value="Contraseña" />

            <x-text-input
                id="password"
                wire:model="password"
                class="block mt-1 w-full"
                type="password"
                required
            />

            <x-input-error :messages="$errors->get('password')" class="mt-2"/>
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label
                for="password_confirmation"
                value="Confirmar contraseña"
            />

            <x-text-input
                id="password_confirmation"
                wire:model="password_confirmation"
                class="block mt-1 w-full"
                type="password"
                required
            />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2"/>
        </div>

        <div class="flex items-center justify-between mt-6">

            <a
                href="{{ route('login') }}"
                wire:navigate
                class="underline text-sm text-gray-600 hover:text-gray-900"
            >
                ¿Ya tienes una cuenta?
            </a>

            <x-primary-button>
                Registrarse
            </x-primary-button>

        </div>

    </form>
</div>