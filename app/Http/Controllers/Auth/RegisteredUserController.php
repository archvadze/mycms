<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
    public function create()
    {
        abort(403, 'Registration is temporarily unavailable.');
        return view('auth.register');
    }
    public function store(Request $request): RedirectResponse
{
        abort(403, 'Registration is temporarily unavailable.');
    $request->validate([
        'name'     => ['required', 'string', 'max:255'],
        'email'    => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
        'phone'    => ['required', 'string', 'max:20'],
        'password' => ['required', 'confirmed', Rules\Password::defaults()],
    ]);

    $user = User::create([
        'name'     => $request->name,
        'email'    => $request->email,
        'password' => Hash::make($request->password),
    ]);

    $user->assignRole('Client');

    Client::create([
        'user_id' => $user->id,
        'name'    => $request->name,
        'email'   => $request->email,
        'phone'   => $request->phone,
    ]);

    event(new Registered($user));

    // Admin notification
    \Illuminate\Support\Facades\Mail::to(config('agency.admin_email'))
        ->send(new \App\Mail\NewUserAdminMail($user));

    Auth::login($user);

    if ($request->has('redirect_to')) {
        return redirect($request->redirect_to);
    }

    return redirect('/')->with('status', 'Registration successful! Please check your email to verify your account.');
}

}
