<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Laravel\Fortify\Features;

/**
 * The two public entry pages. They share one layout (the masthead and the
 * Log in / Sign up switch) but are separate URLs so refresh, back and
 * bookmarks work and Fortify can redirect validation errors to the right form.
 */
class AuthPageController extends Controller
{
    public function login(): View
    {
        return view('auth.login', [
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
        ]);
    }

    public function signup(): View
    {
        return view('auth.signup');
    }
}
