<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/src/TodoStore.php';

$store = new TodoStore();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function sendJson(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        sendJson(['error' => 'Invalid JSON payload.'], 400);
    }
    return $decoded;
}

try {
    if ($method === 'GET') {
        sendJson(['todos' => $store->all()]);
    }

    if ($method === 'POST') {
        $body = getJsonBody();
        $action = $body['action'] ?? 'create';

        if ($action === 'clear_completed') {
            $removed = $store->clearCompleted();
            sendJson(['removed' => $removed, 'todos' => $store->all()]);
        }

        $title = isset($body['title']) ? (string) $body['title'] : '';
        $priority = isset($body['priority']) ? (string) $body['priority'] : 'medium';
        $dueDate = isset($body['dueDate']) ? (string) $body['dueDate'] : null;

        $todo = $store->add($title, $priority, $dueDate);
        sendJson(['todo' => $todo], 201);
    }

    if ($method === 'PATCH' || $method === 'PUT') {
        $body = getJsonBody();
        $id = isset($body['id']) ? trim((string) $body['id']) : '';
        if ($id === '') {
            sendJson(['error' => 'Task ID is required.'], 400);
        }

        $updated = $store->update($id, $body);
        if ($updated === null) {
            sendJson(['error' => 'Task not found.'], 404);
        }

        sendJson(['todo' => $updated]);
    }

    if ($method === 'DELETE') {
        $body = getJsonBody();
        $id = isset($_GET['id']) ? trim((string) $_GET['id']) : trim((string) ($body['id'] ?? ''));
        if ($id === '') {
            sendJson(['error' => 'Task ID is required.'], 400);
        }

        $deleted = $store->delete($id);
        if (!$deleted) {
            sendJson(['error' => 'Task not found.'], 404);
        }

        sendJson(['deleted' => true, 'id' => $id]);
    }

    sendJson(['error' => 'Method not allowed.'], 405);
} catch (InvalidArgumentException $e) {
    sendJson(['error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    sendJson(['error' => 'Internal server error.'], 500);
}
