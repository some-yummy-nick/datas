<?php

namespace App\Controllers;

use App\Support\Request;
use App\Support\Response;
use App\Support\Services;

final class ProductController
{
    public function __construct(private readonly Services $services)
    {
    }

    public function index(Request $request): void
    {
        $cacheKey = 'cache:products:' . md5(json_encode($request->query));
        $cached = $this->services->redis->get($cacheKey);

        if ($cached) {
            Response::json(['data' => json_decode($cached, true), 'cache' => 'hit']);
            return;
        }

        $rows = $this->services->products->list($request->query);
        $this->services->redis->set($cacheKey, json_encode($rows), 60);

        Response::json(['data' => $rows, 'cache' => 'miss']);
    }

    public function show(Request $request, int $id): void
    {
        $product = $this->services->products->find($id);

        if (!$product) {
            Response::json(['error' => 'Product not found'], 404);
            return;
        }

        $this->services->mongo->event('product_viewed', [
            'product_id' => $id,
            'user_id' => $request->int('user_id'),
        ]);

        Response::json(['data' => $product]);
    }

    public function store(Request $request): void
    {
        $product = $this->services->products->create($request->body);
        $this->services->elastic->indexProduct($product);
        $this->services->mongo->audit('product', (int) $product['id'], 'created', $request->body);

        Response::json(['data' => $product], 201);
    }

    public function update(Request $request, int $id): void
    {
        $product = $this->services->products->update($id, $request->body);

        if (!$product) {
            Response::json(['error' => 'Product not found'], 404);
            return;
        }

        $this->services->elastic->indexProduct($product);
        $this->services->mongo->audit('product', $id, 'updated', $request->body);

        Response::json(['data' => $product]);
    }

    public function destroy(Request $request, int $id): void
    {
        if (!$this->services->products->deactivate($id)) {
            Response::json(['error' => 'Product not found'], 404);
            return;
        }

        $this->services->elastic->deleteProduct($id);
        $this->services->mongo->audit('product', $id, 'deactivated', []);

        Response::json(['data' => ['deleted' => true]]);
    }
}
