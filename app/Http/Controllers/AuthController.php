<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');
        if (Auth::attempt($credentials)) {
            $level = Auth::user()->level;
            if ($level === 'admin') {
                $request->session()->regenerate();
                return redirect()->intended('adminpanel/home');
            } elseif ($level === 'user' || $level === 'reseller') {
                $request->session()->regenerate();
                return redirect()->intended('dashboard');
            } elseif ($level === 'banned') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->back()->with('error', 'Your Account Has Been Banned');
            } else {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                return redirect()->back()->with('error', 'Invalid Credentials');
            }
        } else {
            return redirect()->back()->with('error', 'Invalid Credentials');
        }
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            're_password' => 'required|same:password',
            'phone' => 'required|unique:users,phone',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone' => $request->phone,
            'apikey' => sha1($request->email.$request->name.$request->password.($request->ip() ?? '127.0.0.1')),
            'level' => 'user',
            'balance' => 0
        ]);

        Auth::login($user);

        return redirect()->intended('dashboard');
    }

    public function logout()
    {
        Auth::logout();
        return redirect()->route('auth.login');
    }

    public function changePass(Request $request)
    {
        $oldPass = $request->old_password;
        $newPass = $request->new_password;
        $newPass2 = $request->new_password2;

        $user = User::find(auth()->user()->id);
        if(Hash::check($oldPass,$user->password))
        {
            if($newPass == $newPass2)
            {
                $user->password = Hash::make($newPass);
                $user->save();

                return redirect()->back()->with('success', 'Password Changed Successfully');
            }else{
                return redirect()->back()->with('error' , 'Password Mismatch');
            }
        }else{
            return redirect()->back()->with('error' , 'Old Password incorrect');
        }

    }

    public function savePin(Request $request)
    {
        $user = User::findOrFail(auth()->id());

        if ($user->level === 'banned') {
            abort(403, 'Akun Anda telah diblokir.');
        }

        $isUpdating = $user->hasPin();

        $rules = [
            'pin' => ['required', 'digits:6', 'confirmed'],
        ];

        $messages = [
            'pin.required' => 'PIN wajib diisi.',
            'pin.digits' => 'PIN harus terdiri dari 6 digit angka.',
            'pin.confirmed' => 'Konfirmasi PIN tidak cocok.',
            'current_password.required' => 'Password akun wajib diisi untuk mengubah PIN.',
        ];

        if ($isUpdating) {
            $rules['current_password'] = ['required', 'string'];
        }

        $validated = $request->validate($rules, $messages);

        if ($isUpdating && !Hash::check($validated['current_password'], $user->password)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Password akun tidak sesuai.',
                    'errors' => ['current_password' => ['Password akun tidak sesuai.']],
                ], 422);
            }

            return redirect()->back()
                ->withErrors(['current_password' => 'Password akun tidak sesuai.'])
                ->with('error', 'Password akun tidak sesuai.');
        }

        $user->pin = Hash::make($validated['pin']);
        $user->save();

        RateLimiter::clear('balance-pin:' . $user->id);

        $successMessage = $isUpdating
            ? 'PIN transaksi berhasil diperbarui.'
            : 'PIN transaksi berhasil diatur. Anda sekarang dapat bertransaksi menggunakan Saldo Akun.';

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
            ], 200);
        }

        return redirect()->back()->with('success', $successMessage);
    }
}
