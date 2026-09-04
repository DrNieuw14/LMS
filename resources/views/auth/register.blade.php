<x-guest-layout>
    <form method="POST" action="{{ route('register') }}">
        @csrf

        <!-- Name -->
        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name')" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- Email Address -->
        <div class="mt-4">
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Role -->
        <div class="mt-4" x-data="{ role: {{ old('role_id', '') ?: 'null' }} }">
            <x-input-label for="role_id" :value="__('I am a...')" />
            <select id="role_id" name="role_id" x-model="role" required
                class="border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm block mt-1 w-full">
                <option value="" disabled selected>Select your role</option>
                @foreach($roles as $role)
                    <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ $role->name }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('role_id')" class="mt-2" />

            @php
                $studentRoleId = $roles->firstWhere('name', 'Student')?->id;
                $facultyRoleId = $roles->firstWhere('name', 'Faculty')?->id;
            @endphp

            <div class="mt-4" x-show="role == {{ $studentRoleId ?? 'null' }}" x-cloak>
                <x-input-label for="student_number" :value="__('Student Number')" />
                <x-text-input id="student_number" class="block mt-1 w-full" type="text" name="student_number" :value="old('student_number')"
                    autocomplete="off" inputmode="numeric" pattern="[0-9]{9}" maxlength="9" placeholder="9-digit student number" />
                <x-input-error :messages="$errors->get('student_number')" class="mt-2" />
            </div>

            <div class="mt-4" x-show="role == {{ $facultyRoleId ?? 'null' }}" x-cloak>
                <x-input-label for="employee_number" :value="__('Employee Number')" />
                <x-text-input id="employee_number" class="block mt-1 w-full" type="text" name="employee_number" :value="old('employee_number')" autocomplete="off" />
                <x-input-error :messages="$errors->get('employee_number')" class="mt-2" />
            </div>
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <!-- CAPTCHA -->
        <div class="mt-6">
            <div class="g-recaptcha" data-sitekey="{{ config('services.recaptcha.site_key') }}" data-callback="onRecaptchaVerified"></div>
            <x-input-error :messages="$errors->get('g-recaptcha-response')" class="mt-2" />
        </div>

        <!-- VEHICLE CHALLENGE: 2nd step, revealed once the checkbox above is checked -->
        <div x-data="{ unlocked: false, selected: [] }" @recaptcha-verified.window="unlocked = true">
            <div class="mt-4 border rounded-lg p-4 bg-gray-50" x-show="unlocked" x-cloak x-transition>
                <p class="text-sm font-medium text-gray-700 mb-3">
                    One more check — select all squares with a
                    <span class="font-semibold capitalize">{{ $challenge['target'] }}</span>
                </p>

                <div class="grid grid-cols-3 gap-2">
                    @foreach($challenge['tiles'] as $i => $type)
                        <button type="button"
                            @click="selected.includes({{ $i }}) ? selected = selected.filter(x => x !== {{ $i }}) : selected.push({{ $i }})"
                            class="aspect-square rounded-lg border-2 bg-white p-2 transition"
                            :class="selected.includes({{ $i }}) ? 'border-indigo-600 ring-2 ring-indigo-300' : 'border-gray-200 hover:border-gray-300'">
                            <x-vehicle-icon :type="$type" />
                        </button>
                    @endforeach
                </div>

                <template x-for="i in selected" :key="i">
                    <input type="hidden" name="vehicle_selection[]" :value="i">
                </template>

                <x-input-error :messages="$errors->get('vehicle_selection')" class="mt-2" />
            </div>

            <div class="flex items-center justify-end mt-4">
                <a class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500" href="{{ route('login') }}">
                    {{ __('Already registered?') }}
                </a>

                <x-primary-button class="ms-4" x-bind:disabled="!unlocked || selected.length === 0" x-bind:class="(!unlocked || selected.length === 0) ? 'opacity-50 cursor-not-allowed' : ''">
                    {{ __('Register') }}
                </x-primary-button>
            </div>
        </div>
    </form>

    <script>
        function onRecaptchaVerified() {
            window.dispatchEvent(new CustomEvent('recaptcha-verified'));
        }
    </script>
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</x-guest-layout>
