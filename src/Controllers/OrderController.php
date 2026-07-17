<?php

namespace App\Controllers;

use App\Support\Request;
use App\Support\Response;
use App\Support\Services;

final class OrderController
{
    public function __construct(private readonly Services $services)
    {
    }

    public function store(Request $request): void
    {
        $cartId = $request->string('cart_id', 'guest');
        $userId = $request->int('user_id', 1);
        $lockKey = "lock:order:{$cartId}";

        if (!$this->services->redis->acquireLock($lockKey, 10)) {
            Response::json(['error' => 'Order is already being processed'], 409);
            return;
        }

        try {
            $order = $this->services->orders->createFromItems($userId, $this->services->cart($cartId));
            $this->services->redis->del("cart:{$cartId}");
            $this->services->mongo->event('order_created', [
                'user_id' => $userId,
                'order_id' => (int) $order['id'],
            ]);

            Response::json(['data' => $order], 201);
        } finally {
            $this->services->redis->releaseLock($lockKey);
        }
    }

    public function show(Request $request, int $id): void
    {
        $order = $this->services->orders->find($id);

        Response::json($order ? ['data' => $order] : ['error' => 'Order not found'], $order ? 200 : 404);
    }
}
