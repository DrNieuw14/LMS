<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Rules\Recaptcha;
use App\Rules\VehicleChallenge;
use App\Services\VehicleChallengeService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(VehicleChallengeService $challenge): View
    {
        // Admin is intentionally excluded — Admin accounts are provisioned
        // directly (seeder/tinker for now), not self-registered.
        $roles = Role::whereIn('name', ['Faculty', 'Student'])->orderBy('name')->get();

        return view('auth.register', ['roles' => $roles, 'challenge' => $challenge->generate()]);
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $registrableRoles = Role::whereIn('name', ['Faculty', 'Student'])->get()->keyBy('name');
        $studentRoleId = $registrableRoles->get('Student')?->id;
        $facultyRoleId = $registrableRoles->get('Faculty')?->id;

        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role_id' => ['required', Rule::in($registrableRoles->pluck('id'))],
            'student_number' => ['required_if:role_id,'.$studentRoleId, 'nullable', 'digits:9', 'unique:'.User::class],
            'employee_number' => ['required_if:role_id,'.$facultyRoleId, 'nullable', 'string', 'max:50', 'unique:'.User::class],
            'g-recaptcha-response' => [new Recaptcha()],
            'vehicle_selection' => ['array', new VehicleChallenge()],
        ]);

        $role = Role::findOrFail($request->role_id);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role_id' => $role->id,
            'student_number' => $role->name === 'Student' ? $request->student_number : null,
            'employee_number' => $role->name === 'Faculty' ? $request->employee_number : null,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
