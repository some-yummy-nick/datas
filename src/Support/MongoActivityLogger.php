<?php

namespace App\Support;

use MongoDB\Driver\BulkWrite;
use MongoDB\Driver\Manager;
use MongoDB\Driver\Query;

final class MongoActivityLogger
{
    private Manager $manager;
    private string $database;

    public function __construct()
    {
        $this->manager = new Manager(env_value('MONGO_URI', 'mongodb://mongo:27017'));
        $this->database = env_value('MONGO_DATABASE', 'marketplace') ?: 'marketplace';
    }

    public function event(string $type, array $payload): void
    {
        $bulk = new BulkWrite();
        $bulk->insert([
            'type' => $type,
            'payload' => $payload,
            'created_at' => new \MongoDB\BSON\UTCDateTime(),
        ]);
        $this->manager->executeBulkWrite("{$this->database}.activity_events", $bulk);
    }

    public function audit(string $entity, int $entityId, string $action, array $changes): void
    {
        $bulk = new BulkWrite();
        $bulk->insert([
            'entity' => $entity,
            'entity_id' => $entityId,
            'action' => $action,
            'changes' => $changes,
            'created_at' => new \MongoDB\BSON\UTCDateTime(),
        ]);
        $this->manager->executeBulkWrite("{$this->database}.audit_logs", $bulk);
    }

    public function userActivity(int $userId, int $limit = 25): array
    {
        $query = new Query(
            ['payload.user_id' => $userId],
            ['sort' => ['created_at' => -1], 'limit' => $limit]
        );

        $rows = [];
        foreach ($this->manager->executeQuery("{$this->database}.activity_events", $query) as $document) {
            $rows[] = json_decode(json_encode($document), true);
        }

        return $rows;
    }
}
