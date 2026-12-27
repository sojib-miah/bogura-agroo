<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

/** One login for everyone: customers, companies and admins, with an email or a mobile number. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request)
    {
        $request->validate(['login' => 'required|string|max:255', 'password' => 'required|string']);

        [$column, $value] = User::parseLogin($request->login);
        $throttle = 'login:'.$value.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttle, 5)) {
            throw ValidationException::withMessages(['login' => 'Too many tries. Wait '.RateLimiter::availableIn($throttle).' seconds and try again.']);
        }

        if (! $value || ! Auth::attempt([$column => $value, 'password' => $request->password], $request->boolean('remember'))) {
            RateLimiter::hit($throttle);
            throw ValidationException::withMessages(['login' => 'That email or phone number and password do not match.']);
        }

        RateLimiter::clear($throttle);
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages(['login' => 'This account is blocked. Contact support for help.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(match (true) {
            $user->can('access admin') => '/admin',
            $user->isVendor() => '/seller',
            default => '/',
        });
    }

    public function showRegister(Request $request)
    {
        return Inertia::render('Auth/Register', [
            'seller' => $request->boolean('seller'),
            'districts' => config('marketplace.districts'),
        ]);
    }

    public function register(Request $request)
    {
        [$column, $value] = User::parseLogin((string) $request->login);

        $request->validate([
            'name' => 'required|string|max:255',
            'login' => ['required', 'string', 'max:255', function ($attribute, $input, $fail) use ($column, $value) {
                if (! $value || ($column === 'email' && ! filter_var($value, FILTER_VALIDATE_EMAIL))) {
                    $fail('Enter a valid email address or an 11-digit mobile number, like 01712345678.');
                } elseif (User::where($column, $value)->exists()) {
                    $fail('There is already an account with this '.($column === 'email' ? 'email.' : 'phone number.'));
                }
            }],
            'password' => 'required|string|min:6|confirmed',
            'as_vendor' => 'boolean',
            ...($request->boolean('as_vendor') ? static::shopRules() : []),
        ]);

        $user = DB::transaction(function () use ($request, $column, $value) {
            $user = User::create(['name' => $request->name, $column => $value, 'password' => $request->password]);
            $user->assignRole($request->boolean('as_vendor') ? 'vendor' : 'user');

            if ($request->boolean('as_vendor')) {
                static::openShop($user, $request);
            }

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return ($request->boolean('as_vendor') ? redirect('/seller') : redirect()->intended('/'))->with('status', 'Your account is ready.');
    }

    public static function shopRules(): array
    {
        return [
            'shop_name' => 'required|string|max:255|unique:vendors,shop_name',
            'division' => ['required', Rule::in(array_keys(config('marketplace.districts')))],
            'district' => ['required', Rule::in(array_merge(...array_values(config('marketplace.districts'))))],
        ];
    }

    public static function openShop(User $user, Request $request): Vendor
    {
        return Vendor::create([
            'user_id' => $user->id,
            'shop_name' => $request->shop_name,
            'slug' => Vendor::uniqueSlug($request->shop_name),
            'division' => $request->division,
            'district' => $request->district,
            'phone' => $user->phone,
            'email' => $user->email,
            'status' => SiteSetting::get('vendor_auto_approve') ? 'approved' : 'pending',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    public function showForgot()
    {
        return Inertia::render('Auth/Forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);
        Password::sendResetLink($request->only('email'));

        // The same answer either way, so nobody can find out who has an account
        return back()->with('status', 'If this email has an account, a reset link is on its way.');
    }

    public function showReset(Request $request, string $token)
    {
        return Inertia::render('Auth/Reset', ['token' => $token, 'email' => $request->email]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|string|min:6|confirmed']);

        $status = Password::reset($data, fn (User $user, string $password) => $user->forceFill([
            'password' => $password,
            'remember_token' => Str::random(60),
        ])->save());

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('status', 'Password changed. Log in with the new one.')
            : back()->withErrors(['email' => __($status)]);
    }
}
