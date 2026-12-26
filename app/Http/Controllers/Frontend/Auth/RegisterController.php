<?php

namespace App\Http\Controllers\Frontend\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class RegisterController extends Controller
{
    public function show()
    {
        return Inertia::render('Frontend/Auth/Register');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|confirmed|min:6',
            'as_vendor' => 'boolean',
            'shop_name' => 'required_if:as_vendor,true|nullable|string|max:255|unique:vendors,shop_name',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        if ($request->as_vendor) {
            $user->assignRole('vendor');

            Vendor::create([
                'user_id' => $user->id,
                'shop_name' => $request->shop_name,
                'slug' => Str::slug($request->shop_name) . '-' . uniqid(),
                'status' => 'pending',
                'commission_rate' => 10.00,
            ]);
        } else {
            $user->assignRole('user');
        }

        // Register করলে auto-login নয় — login page-এ redirect
        return redirect()
            ->route('login')
            ->with('status', 'Registration successful! Please login to continue.');
    }
}