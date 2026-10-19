<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Http\Responses\LoginResponse as FortifyLoginResponse;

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
