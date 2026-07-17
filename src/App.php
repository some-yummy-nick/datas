<?php

namespace App;

use App\Controllers\ActivityController;
use App\Controllers\CartController;
use App\Controllers\HealthController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Controllers\ReportController;
use App\Controllers\SearchController;
use App\Support\Database;
use App\Support\Request;
use App\Support\Response;
use App\Support\Services;
use Throwable;

final class App
{
    private Services $services;
    private HealthController $health;
    private ProductController $products;
    private CartController $cart;
    private OrderController $orders;
    private SearchController $search;
    private ReportController $reports;
    private ActivityController $activity;

    public function __construct(Database $database)
    {
        $this->services = new Services($database);
        $this->health = new HealthController();
        $this->products = new ProductController($this->services);
        $this->cart = new CartController($this->services);
        $this->orders = new OrderController($this->services);
        $this->search = new SearchController($this->services);
        $this->reports = new ReportController($this->services);
        $this->activity = new ActivityController($this->services);
    }

    public function handle(Request $request): void
    {
        try {
            $this->rateLimit($request);
            $method = $request->method;
            $path = $request->path;

            if ($method === 'GET' && $path === '/health') {
                $this->health->show($request);
                return;
            }

            if ($method === 'GET' && $path === '/api/products') {
                $this->products->index($request);
                return;
            }

            if ($method === 'POST' && $path === '/api/products') {
                $this->products->store($request);
                return;
            }

            if (preg_match('#^/api/products/(\d+)$#', $path, $matches)) {
                $this->routeProduct($request, $method, (int) $matches[1]);
                return;
            }

            if ($method === 'POST' && $path === '/api/cart/items') {
                $this->cart->storeItem($request);
                return;
            }

            if ($method === 'GET' && $path === '/api/cart') {
                $this->cart->show($request);
                return;
            }

            if ($method === 'POST' && $path === '/api/orders') {
                $this->orders->store($request);
                return;
            }

            if ($method === 'GET' && preg_match('#^/api/orders/(\d+)$#', $path, $matches)) {
                $this->orders->show($request, (int) $matches[1]);
                return;
            }

            if ($method === 'GET' && $path === '/api/search') {
                $this->search->index($request);
                return;
            }

            if ($method === 'GET' && preg_match('#^/api/search/doc/(\d+)$#', $path, $matches)) {
                $this->search->document($request, (int) $matches[1]);
                return;
            }

            if ($method === 'GET' && $path === '/api/admin/reports/sales') {
                $this->reports->sales($request);
                return;
            }

            if ($method === 'GET' && $path === '/api/admin/reports/top-products') {
                $this->reports->topProducts($request);
                return;
            }

            if ($method === 'GET' && preg_match('#^/api/users/(\d+)/activity$#', $path, $matches)) {
                $this->activity->user($request, (int) $matches[1]);
                return;
            }

            Response::json(['error' => 'Route not found'], 404);
        } catch (Throwable $exception) {
            Response::json(['error' => $exception->getMessage()], 500);
        }
    }

    private function routeProduct(Request $request, string $method, int $id): void
    {
        match ($method) {
            'GET' => $this->products->show($request, $id),
            'PATCH' => $this->products->update($request, $id),
            'DELETE' => $this->products->destroy($request, $id),
            default => Response::json(['error' => 'Route not found'], 404),
        };
    }

    private function rateLimit(Request $request): void
    {
        if (!str_starts_with($request->path, '/api/search') && !str_starts_with($request->path, '/api/orders')) {
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $count = $this->services->redis->incr('rate:' . md5($request->path . $ip), 60);

        if ($count > 60) {
            Response::json(['error' => 'Too many requests'], 429);
            exit;
        }
    }
}
