<?php

namespace App\Repositories;

use PDO;

final class OrderRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function createFromItems(int $userId, array $items): array
    {
        if ($items === []) {
            throw new \InvalidArgumentException('Cart is empty');
        }

        $this->pdo->beginTransaction();

        try {
            $order = $this->pdo->prepare('INSERT INTO orders (user_id, total) VALUES (:user_id, 0)');
            $order->execute(['user_id' => $userId]);
            $orderId = (int) $this->pdo->lastInsertId();
            $total = 0.0;

            foreach ($items as $item) {
                $productId = (int) $item['product_id'];
                $quantity = max(1, (int) $item['quantity']);

                $product = $this->pdo->prepare(
                    'SELECT p.id, p.price, i.quantity, i.reserved
                     FROM products p
                     JOIN inventory i ON i.product_id = p.id
                     WHERE p.id = :id AND p.is_active = 1
                     FOR UPDATE'
                );
                $product->execute(['id' => $productId]);
                $row = $product->fetch();

                if (!$row || ((int) $row['quantity'] - (int) $row['reserved']) < $quantity) {
                    throw new \RuntimeException("Not enough inventory for product {$productId}");
                }

                $unitPrice = (float) $row['price'];
                $lineTotal = $unitPrice * $quantity;
                $total += $lineTotal;

                $this->pdo->prepare(
                    'INSERT INTO order_items (order_id, product_id, quantity, unit_price, total)
                     VALUES (:order_id, :product_id, :quantity, :unit_price, :total)'
                )->execute([
                    'order_id' => $orderId,
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total' => $lineTotal,
                ]);

                $this->pdo->prepare(
                    'UPDATE inventory SET quantity = quantity - :quantity WHERE product_id = :product_id'
                )->execute(['quantity' => $quantity, 'product_id' => $productId]);
            }

            $this->pdo->prepare('UPDATE orders SET total = :total WHERE id = :id')
                ->execute(['total' => $total, 'id' => $orderId]);

            $this->pdo->commit();

            return $this->find($orderId);
        } catch (\Throwable $exception) {
            $this->pdo->rollBack();
            throw $exception;
        }
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM orders WHERE id = :id');
        $statement->execute(['id' => $id]);
        $order = $statement->fetch();

        if (!$order) {
            return null;
        }

        $items = $this->pdo->prepare(
            'SELECT oi.*, p.name, p.sku
             FROM order_items oi
             JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id'
        );
        $items->execute(['order_id' => $id]);
        $order['items'] = $items->fetchAll();

        return $order;
    }
}
