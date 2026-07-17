<?php

namespace App\Controllers;

use App\Support\Request;
use App\Support\Response;
use App\Support\Services;

final class ReportController
{
    public function __construct(private readonly Services $services)
    {
    }

    public function sales(Request $request): void
    {
        $statement = $this->services->pdo->query(
            "SELECT DATE(created_at) AS day, COUNT(*) AS orders_count, SUM(total) AS revenue
             FROM orders
             GROUP BY DATE(created_at)
             ORDER BY day DESC
             LIMIT 30"
        );

        Response::json(['data' => $statement->fetchAll()]);
    }

    public function topProducts(Request $request): void
    {
        $statement = $this->services->pdo->query(
            "SELECT p.id, p.name, SUM(oi.quantity) AS units_sold, SUM(oi.total) AS revenue
             FROM order_items oi
             JOIN products p ON p.id = oi.product_id
             GROUP BY p.id, p.name
             ORDER BY units_sold DESC
             LIMIT 20"
        );

        Response::json(['data' => $statement->fetchAll()]);
    }
}
