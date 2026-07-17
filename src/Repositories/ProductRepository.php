<?php

namespace App\Repositories;

use PDO;

final class ProductRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function list(array $filters): array
    {
        $where = ['p.is_active = 1'];
        $params = [];

        if (($filters['category'] ?? '') !== '') {
            $where[] = 'c.name = :category';
            $params['category'] = $filters['category'];
        }
        if (($filters['brand'] ?? '') !== '') {
            $where[] = 'p.brand = :brand';
            $params['brand'] = $filters['brand'];
        }
        if (($filters['min_price'] ?? '') !== '') {
            $where[] = 'p.price >= :min_price';
            $params['min_price'] = $filters['min_price'];
        }
        if (($filters['max_price'] ?? '') !== '') {
            $where[] = 'p.price <= :max_price';
            $params['max_price'] = $filters['max_price'];
        }
        if (($filters['q'] ?? '') !== '') {
            $where[] = 'MATCH(p.name, p.description) AGAINST (:q IN NATURAL LANGUAGE MODE)';
            $params['q'] = $filters['q'];
        }

        $order = match ($filters['sort'] ?? '') {
            'price_asc' => 'p.price ASC',
            'price_desc' => 'p.price DESC',
            'rating' => 'p.rating DESC',
            default => 'p.id DESC',
        };

        $limit = min(50, max(1, (int) ($filters['limit'] ?? 20)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $offset = ($page - 1) * $limit;

        $sql = "SELECT p.*, c.name AS category_name, i.quantity, i.reserved
            FROM products p
            JOIN categories c ON c.id = p.category_id
            JOIN inventory i ON i.product_id = p.id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY {$order}
            LIMIT {$limit} OFFSET {$offset}";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name, i.quantity, i.reserved
             FROM products p
             JOIN categories c ON c.id = p.category_id
             JOIN inventory i ON i.product_id = p.id
             WHERE p.id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();

        return $row ?: null;
    }

    public function create(array $data): array
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO products (category_id, sku, brand, name, description, price, is_active)
             VALUES (:category_id, :sku, :brand, :name, :description, :price, :is_active)'
        );
        $statement->execute([
            'category_id' => $data['category_id'],
            'sku' => $data['sku'],
            'brand' => $data['brand'],
            'name' => $data['name'],
            'description' => $data['description'],
            'price' => $data['price'],
            'is_active' => $data['is_active'] ?? 1,
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $inventory = $this->pdo->prepare('INSERT INTO inventory (product_id, quantity) VALUES (:id, :quantity)');
        $inventory->execute(['id' => $id, 'quantity' => $data['quantity'] ?? 0]);

        return $this->find($id);
    }

    public function update(int $id, array $data): ?array
    {
        $current = $this->find($id);
        if (!$current) {
            return null;
        }

        $fields = ['category_id', 'sku', 'brand', 'name', 'description', 'price', 'is_active'];
        $sets = [];
        $params = ['id' => $id];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $sets[] = "{$field} = :{$field}";
                $params[$field] = $data[$field];
            }
        }

        if ($sets) {
            $statement = $this->pdo->prepare('UPDATE products SET ' . implode(', ', $sets) . ' WHERE id = :id');
            $statement->execute($params);
        }

        if (array_key_exists('quantity', $data)) {
            $inventory = $this->pdo->prepare('UPDATE inventory SET quantity = :quantity WHERE product_id = :id');
            $inventory->execute(['quantity' => $data['quantity'], 'id' => $id]);
        }

        return $this->find($id);
    }

    public function deactivate(int $id): bool
    {
        $statement = $this->pdo->prepare('UPDATE products SET is_active = 0 WHERE id = :id');
        $statement->execute(['id' => $id]);

        return $statement->rowCount() > 0;
    }
}
