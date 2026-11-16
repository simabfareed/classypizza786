<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $wasAdmin = $request->user()?->canAccessAdmin() && str_contains((string) $request->headers->get('referer'), '/admin');

        // Keep the guest's cart across logout.
        $cart = $request->session()->get('cart');

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($cart) {
            $request->session()->put('cart', $cart);
        }

        return redirect()->route($wasAdmin ? 'admin.login' : 'home');
    }
}
