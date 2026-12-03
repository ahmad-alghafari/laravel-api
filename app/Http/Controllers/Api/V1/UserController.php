<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\UserResource;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Return the authenticated user for API v1.
     */
    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
