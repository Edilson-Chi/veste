<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Http\Responses\LoginResponse as FortifyLoginResponse;

/**
 * What happens after a successful login: a "Welcome back" toast, then Fortify's usual redirect.
 */
class LoginResponse extends FortifyLoginResponse
{
    /**
     * Add the Blade welcome message; Fortify handles redirects and JSON.
     *
     * @param  Request  $request
     */
    public function toResponse($request)
    {
        if (! $request->wantsJson()) {
            $request->session()->flash('toast', ['type' => 'success', 'message' => __('Welcome back')]);
        }

        return parent::toResponse($request);
    }
}
