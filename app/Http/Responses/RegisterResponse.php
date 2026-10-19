<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Http\Responses\RegisterResponse as FortifyRegisterResponse;

class RegisterResponse extends FortifyRegisterResponse
{
    /**
     * Add the Blade welcome message; Fortify handles redirects and JSON.
     *
     * @param  Request  $request
     */
    public function toResponse($request)
    {
        if (! $request->wantsJson()) {
            $request->session()->flash('toast', [
                'type' => 'success',
                'message' => __('Welcome to Veste, :name', ['name' => $request->user()->first_name]),
            ]);
        }

        return parent::toResponse($request);
    }
}
