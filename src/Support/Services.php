<?php

namespace App\Support;

use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use PDO;

final class Services
{
    public readonly PDO $pdo;
    public readonly ProductRepository $products;
    public readonly OrderRepository $orders;
    public readonly RedisClient $redis;
    public readonly MongoActivityLogger $mongo;
    public readonly ElasticsearchClient $elastic;

    public function __construct(public readonly Database $database)
    {
        $this->pdo = $this->database->pdo();
        $this->products = new ProductRepository($this->pdo);
        $this->orders = new OrderRepository($this->pdo);
        $this->redis = new RedisClient();
        $this->mongo = new MongoActivityLogger();
        $this->elastic = new ElasticsearchClient();
    }

    public function cart(string $cartId): array
    {
        $payload = $this->redis->get("cart:{$cartId}");
        $cart = $payload ? json_decode($payload, true) : [];

        return is_array($cart) ? $cart : [];
    }
}
