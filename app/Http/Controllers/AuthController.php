<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        if (!Auth::attempt(['email' => (string) $request->email, 'password' => (string) $request->password])) {
            return back()->withInput($request->only('email'))->with('error', 'Email or password not correct');
        }
        $request->session()->regenerate();
        return redirect()->route('events.index');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
