<?php

namespace App\Http\Controllers\Api\v1\Auth;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\v1\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function __invoke(RegisterRequest $request, CreateNewUser $creator): JsonResponse
    {
        $user = $creator->create($request->only([
            'name',
            'email',
            'password',
            'password_confirmation',
        ]));
        $user->assignRole('viewer');

        Auth::login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return UserResource::make($user)
            ->response()
            ->setStatusCode(201);
    }
}
