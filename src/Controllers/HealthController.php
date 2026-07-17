<?php

namespace App\Controllers;

use App\Support\Request;
use App\Support\Response;

final class HealthController
{
    public function show(Request $request): void
    {
        Response::json(['status' => 'ok']);
    }
}
