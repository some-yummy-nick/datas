<?php

namespace App\Controllers;

use App\Support\Request;
use App\Support\Response;
use App\Support\Services;

final class SearchController
{
    public function __construct(private readonly Services $services)
    {
    }

    public function index(Request $request): void
    {
        $this->services->mongo->event('search_performed', [
            'q' => $request->string('q'),
            'user_id' => $request->int('user_id'),
        ]);

        Response::json(['data' => $this->services->elastic->search($request->query)]);
    }

    public function document(Request $request, int $id): void
    {
        $document = $this->services->elastic->productDocument($id);

        if (($document['found'] ?? false) !== true) {
            Response::json(['error' => 'Search document not found'], 404);
            return;
        }

        Response::json(['data' => $document]);
    }
}
