<?php

namespace App\Controllers;

use App\Support\Request;
use App\Support\Response;
use App\Support\Services;

final class CartController
{
    public function __construct(private readonly Services $services)
    {
    }

    public function storeItem(Request $request): void
    {
        $cartId = $request->string('cart_id', 'guest');
        $cart = $this->services->cart($cartId);
        $cart[] = [
            'product_id' => $request->int('product_id'),
            'quantity' => max(1, $request->int('quantity', 1)),
        ];

        $this->services->redis->set("cart:{$cartId}", json_encode($cart), 86400);
        $this->services->mongo->event('cart_item_added', [
            'cart_id' => $cartId,
            'product_id' => $request->int('product_id'),
        ]);

        Response::json(['data' => ['cart_id' => $cartId, 'items' => $cart]], 201);
    }

    public function show(Request $request): void
    {
        $cartId = $request->string('cart_id', 'guest');

        Response::json(['data' => [
            'cart_id' => $cartId,
            'items' => $this->services->cart($cartId),
        ]]);
    }
}
