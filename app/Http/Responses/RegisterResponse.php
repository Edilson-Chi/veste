<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        return redirect()
            ->intended(config('fortify.home'))
            ->with('toast', [
                'type' => 'success',
                'message' => __('Welcome to Veste, :name', ['name' => $request->user()->first_name]),
            ]);
    }
}
