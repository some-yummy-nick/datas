<?php

namespace App\Controllers;

use App\Support\Request;
use App\Support\Response;
use App\Support\Services;

final class ActivityController
{
    public function __construct(private readonly Services $services)
    {
    }

    public function user(Request $request, int $userId): void
    {
        Response::json(['data' => $this->services->mongo->userActivity($userId)]);
    }
}
