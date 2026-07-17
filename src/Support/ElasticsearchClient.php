<?php

namespace App\Support;

final class ElasticsearchClient
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = rtrim(env_value('ELASTICSEARCH_URL', 'http://elasticsearch:9200') ?: '', '/');
    }

    public function indexProduct(array $product): void
    {
        $this->request('PUT', '/products/_doc/' . $product['id'], [
            'id' => (int) $product['id'],
            'category' => $product['category_name'] ?? null,
            'brand' => $product['brand'],
            'name' => $product['name'],
            'description' => $product['description'],
            'price' => (float) $product['price'],
            'rating' => (float) $product['rating'],
            'is_active' => (bool) $product['is_active'],
            'updated_at' => $product['updated_at'] ?? null,
        ]);
    }

    public function deleteProduct(int $id): void
    {
        $this->request('DELETE', '/products/_doc/' . $id, null, false);
    }

    public function productDocument(int $id): array
    {
        return $this->request('GET', '/products/_doc/' . $id);
    }

    public function search(array $query): array
    {
        $filters = [['term' => ['is_active' => true]]];

        if (($query['category'] ?? '') !== '') {
            $filters[] = ['term' => ['category.keyword' => $query['category']]];
        }
        if (($query['min_price'] ?? '') !== '') {
            $filters[] = ['range' => ['price' => ['gte' => (float) $query['min_price']]]];
        }
        if (($query['max_price'] ?? '') !== '') {
            $filters[] = ['range' => ['price' => ['lte' => (float) $query['max_price']]]];
        }

        $searchText = trim((string) ($query['q'] ?? ''));
        $must = $searchText === ''
            ? ['match_all' => new \stdClass()]
            : [
                'multi_match' => [
                    'query' => $searchText,
                    'fields' => ['name^3', 'brand^2', 'description'],
                    'fuzziness' => 'AUTO',
                ],
            ];

        $body = [
            'query' => [
                'bool' => [
                    'must' => $must,
                    'filter' => $filters,
                ],
            ],
            'highlight' => ['fields' => ['name' => new \stdClass(), 'description' => new \stdClass()]],
            'size' => min(50, max(1, (int) ($query['limit'] ?? 20))),
        ];

        if (($query['sort'] ?? '') === 'price_asc') {
            $body['sort'] = [['price' => 'asc']];
        } elseif (($query['sort'] ?? '') === 'price_desc') {
            $body['sort'] = [['price' => 'desc']];
        } elseif (($query['sort'] ?? '') === 'rating') {
            $body['sort'] = [['rating' => 'desc']];
        }

        return $this->request('GET', '/products/_search', $body);
    }

    private function request(string $method, string $path, ?array $body = null, bool $throw = true): array
    {
        $headers = "Content-Type: application/json\r\n";
        $options = [
            'http' => [
                'method' => $method,
                'header' => $headers,
                'ignore_errors' => true,
            ],
        ];

        if ($body !== null) {
            $options['http']['content'] = json_encode($body);
        }

        $response = file_get_contents($this->baseUrl . $path, false, stream_context_create($options));
        if ($response === false) {
            if ($throw) {
                throw new \RuntimeException('Elasticsearch request failed');
            }
            return [];
        }

        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : [];
    }
}
