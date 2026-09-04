@php($user = auth()->user())

<x-app-layout>

    <div class="bg-white rounded-xl shadow-lg p-6 lg:p-8" x-data="{ tab: '{{ $errors->updatePassword->isNotEmpty() || $errors->userDeletion->isNotEmpty() ? 'security' : 'profile' }}' }">

        <div class="flex items-center gap-3 mb-6">
            <div class="w-11 h-11 rounded-full bg-gray-100 flex items-center justify-center text-xl shrink-0">⚙️</div>
            <div>
                <h3 class="text-xl font-bold text-gray-800">Settings</h3>
                <p class="text-sm text-gray-500">Manage your account settings and preferences.</p>
            </div>
        </div>

        @if(session('status') === 'profile-updated')
            <div class="mb-6 p-3 bg-green-100 text-green-800 rounded-lg text-sm">Profile updated.</div>
        @elseif(session('status') === 'photo-updated')
            <div class="mb-6 p-3 bg-green-100 text-green-800 rounded-lg text-sm">Profile photo updated.</div>
        @elseif(session('status') === 'password-updated')
            <div class="mb-6 p-3 bg-green-100 text-green-800 rounded-lg text-sm">Password updated.</div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-[200px_1fr_300px] gap-6 items-start">

            <!-- LEFT NAV -->
            <div>
                <p class="text-xs font-bold text-gray-400 uppercase px-3 mb-2">Account</p>
                <button type="button" @click="tab = 'profile'"
                    class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-left mb-1"
                    :class="tab === 'profile' ? 'bg-green-50 text-green-700 font-semibold border-l-2 border-green-600' : 'text-gray-600 hover:bg-gray-50'">
                    👤 Profile
                </button>
                <button type="button" @click="tab = 'security'"
                    class="w-full flex items-center gap-2 px-3 py-2 rounded-lg text-sm text-left"
                    :class="tab === 'security' ? 'bg-green-50 text-green-700 font-semibold border-l-2 border-green-600' : 'text-gray-600 hover:bg-gray-50'">
                    🔒 Password &amp; Security
                </button>
            </div>

            <!-- CENTER CONTENT -->
            <div class="border rounded-xl p-6">

                <!-- PROFILE TAB -->
                <div x-show="tab === 'profile'">
                    <h4 class="font-semibold text-gray-800">Profile</h4>
                    <p class="text-xs text-gray-500 mb-6">Update your personal information and contact details.</p>

                    <div class="flex items-start gap-4 mb-6">
                        <div class="relative w-20 h-20 shrink-0">
                            @if($user->photo_url)
                                <img src="{{ $user->photo_url }}" class="w-20 h-20 rounded-full object-cover border">
                            @else
                                <div class="w-20 h-20 rounded-full bg-gray-300 text-gray-600 flex items-center justify-center text-2xl font-bold">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            @endif

                            <form method="POST" action="{{ route('profile.upload-photo') }}" enctype="multipart/form-data" id="photoForm">
                                @csrf
                                <label for="photoInput" title="Change photo"
                                    class="absolute bottom-0 right-0 w-7 h-7 rounded-full bg-white border shadow flex items-center justify-center cursor-pointer hover:bg-gray-50 text-sm">
                                    📷
                                </label>
                                <input type="file" name="photo" id="photoInput" accept="image/*" class="hidden" onchange="document.getElementById('photoForm').submit()">
                            </form>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-700">Profile Photo</p>
                            <p class="text-xs text-gray-400">JPG, PNG or GIF. Max size 2MB.</p>
                            @error('photo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                        @csrf
                        @method('patch')

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                                    class="border-gray-300 rounded-md shadow-sm block w-full">
                                @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                                    class="border-gray-300 rounded-md shadow-sm block w-full">
                                @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        @if($user->employee_number)
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Employee ID</label>
                                <input type="text" value="{{ $user->employee_number }}" disabled
                                    class="border-gray-200 bg-gray-50 text-gray-500 rounded-md shadow-sm block w-full sm:max-w-xs">
                                <p class="text-xs text-gray-400 mt-1">Provided by the university (read-only)</p>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Contact Number (optional)</label>
                                <input type="text" name="contact_number" value="{{ old('contact_number', $user->contact_number) }}"
                                    class="border-gray-300 rounded-md shadow-sm block w-full">
                                @error('contact_number') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Office Location (optional)</label>
                                <input type="text" name="office_location" value="{{ old('office_location', $user->office_location) }}"
                                    class="border-gray-300 rounded-md shadow-sm block w-full">
                                @error('office_location') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                💾 Save Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- PASSWORD & SECURITY TAB -->
                <div x-show="tab === 'security'" x-cloak>
                    <h4 class="font-semibold text-gray-800">Password &amp; Security</h4>
                    <p class="text-xs text-gray-500 mb-6">Update your password and manage account security.</p>

                    <form method="POST" action="{{ route('password.update') }}" class="space-y-4 mb-10">
                        @csrf
                        @method('put')

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                            <input type="password" name="current_password" autocomplete="current-password" class="border-gray-300 rounded-md shadow-sm block w-full sm:max-w-sm">
                            @error('current_password', 'updatePassword') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:max-w-sm">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                                <input type="password" name="password" autocomplete="new-password" class="border-gray-300 rounded-md shadow-sm block w-full">
                                @error('password', 'updatePassword') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password</label>
                                <input type="password" name="password_confirmation" autocomplete="new-password" class="border-gray-300 rounded-md shadow-sm block w-full">
                            </div>
                        </div>

                        <div>
                            <button type="submit" class="bg-gradient-to-r from-green-500 to-blue-500 text-white px-5 py-2 rounded-lg shadow hover:opacity-90 text-sm font-medium">
                                🔒 Update Password
                            </button>
                        </div>
                    </form>

                    <div class="border-t pt-6" x-data="{ confirmingDeletion: {{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }} }">
                        <h5 class="font-semibold text-red-700 mb-1">⚠️ Danger Zone</h5>
                        <p class="text-xs text-gray-500 mb-3">Once your account is deleted, all of its data is permanently gone. This cannot be undone.</p>

                        <button type="button" @click="confirmingDeletion = true"
                            class="border border-red-200 text-red-600 px-4 py-2 rounded-lg text-sm hover:bg-red-50">
                            🗑 Delete Account
                        </button>

                        <div x-show="confirmingDeletion" x-cloak class="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4" @click.self="confirmingDeletion = false">
                            <div class="bg-white rounded-xl shadow-xl max-w-sm w-full p-6">
                                <h4 class="font-semibold text-gray-800 mb-1">Delete your account?</h4>
                                <p class="text-xs text-gray-500 mb-4">Enter your password to confirm. This is permanent.</p>

                                <form method="POST" action="{{ route('profile.destroy') }}">
                                    @csrf
                                    @method('delete')
                                    <input type="password" name="password" placeholder="Password"
                                        class="border-gray-300 rounded-md shadow-sm block w-full text-sm mb-1">
                                    @error('password', 'userDeletion') <p class="text-xs text-red-600 mb-2">{{ $message }}</p> @enderror

                                    <div class="flex justify-end gap-2 mt-4">
                                        <button type="button" @click="confirmingDeletion = false" class="border px-4 py-2 rounded-lg text-sm text-gray-600 hover:bg-gray-50">Cancel</button>
                                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-medium">Delete Account</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT SIDEBAR -->
            <div class="space-y-6">
                <div class="border rounded-xl p-5">
                    <h4 class="font-semibold text-gray-800 mb-1">Profile Overview</h4>
                    <p class="text-xs text-gray-500 mb-4">This information is used across the LMS for communication and reports.</p>

                    <div class="flex items-center gap-3 mb-4">
                        @if($user->photo_url)
                            <img src="{{ $user->photo_url }}" class="w-14 h-14 rounded-full object-cover border">
                        @else
                            <div class="w-14 h-14 rounded-full bg-green-100 text-green-700 flex items-center justify-center text-lg font-bold">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                        <div>
                            <p class="font-semibold text-gray-800 text-sm">{{ $user->name }}</p>
                            <p class="text-xs text-gray-500">{{ $user->role->name ?? '—' }}</p>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs text-gray-600 border-t pt-3">
                        <p class="flex items-center gap-2">✉️ {{ $user->email }}</p>
                        @if($user->contact_number)
                            <p class="flex items-center gap-2">📞 {{ $user->contact_number }}</p>
                        @endif
                        @if($user->office_location)
                            <p class="flex items-center gap-2">📍 {{ $user->office_location }}</p>
                        @endif
                        <p class="flex items-center gap-2">🗓️ Joined on {{ $user->created_at->format('M d, Y') }}</p>
                    </div>
                </div>

                <div class="border rounded-xl p-5">
                    <h4 class="font-semibold text-gray-800 mb-3">Quick Actions</h4>
                    <button type="button" @click="tab = 'security'"
                        class="w-full flex items-center justify-between border rounded-lg px-3 py-2 text-sm hover:bg-gray-50">
                        <span class="flex items-center gap-2">🔒 Change Password</span>
                        <span class="text-gray-400">›</span>
                    </button>
                </div>
            </div>

        </div>

    </div>

</x-app-layout>
