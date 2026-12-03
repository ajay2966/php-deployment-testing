<?php

declare(strict_types=1);

class TodoStore
{
    private string $filePath;

    public function __construct(?string $filePath = null)
    {
        $this->filePath = $filePath ?? dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'todos.json';
        $this->ensureStorageExists();
    }

    private function ensureStorageExists(): void
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        if (!file_exists($this->filePath)) {
            file_put_contents($this->filePath, json_encode([], JSON_PRETTY_PRINT), LOCK_EX);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $handle = fopen($this->filePath, 'rb');
        if ($handle === false) {
            return [];
        }

        try {
            flock($handle, LOCK_SH);
            $contents = stream_get_contents($handle);
            $decoded = json_decode($contents ?: '[]', true);
            return is_array($decoded) ? $decoded : [];
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @param callable(array<int, array<string, mixed>>): array{todos: array<int, array<string, mixed>>, result: mixed} $mutator
     * @return mixed
     */
    private function mutate(callable $mutator)
    {
        $handle = fopen($this->filePath, 'c+b');
        if ($handle === false) {
            throw new RuntimeException('Unable to open todo storage file.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Unable to lock todo storage file.');
            }

            rewind($handle);
            $contents = stream_get_contents($handle);
            $todos = json_decode($contents ?: '[]', true);
            if (!is_array($todos)) {
                $todos = [];
            }

            $outcome = $mutator($todos);
            $updatedTodos = array_values($outcome['todos']);

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode($updatedTodos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL);
            fflush($handle);

            return $outcome['result'];
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function add(string $title, string $priority = 'medium', ?string $dueDate = null): array
    {
        $title = trim($title);
        if ($title === '') {
            throw new InvalidArgumentException('Task title cannot be empty.');
        }
        $titleLen = function_exists('mb_strlen') ? mb_strlen($title) : strlen($title);
        if ($titleLen > 200) {
            throw new InvalidArgumentException('Task title must be 200 characters or fewer.');
        }

        $allowedPriorities = ['low', 'medium', 'high'];
        if (!in_array($priority, $allowedPriorities, true)) {
            $priority = 'medium';
        }

        $cleanDueDate = null;
        if ($dueDate !== null && trim($dueDate) !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($dueDate))) {
                throw new InvalidArgumentException('Due date must be in YYYY-MM-DD format.');
            }
            $cleanDueDate = trim($dueDate);
        }

        $now = gmdate('c');
        $newTodo = [
            'id' => bin2hex(random_bytes(8)),
            'title' => $title,
            'completed' => false,
            'priority' => $priority,
            'dueDate' => $cleanDueDate,
            'createdAt' => $now,
            'updatedAt' => $now,
        ];

        return $this->mutate(static function (array $todos) use ($newTodo): array {
            array_unshift($todos, $newTodo);
            return ['todos' => $todos, 'result' => $newTodo];
        });
    }

    /**
     * @param array<string, mixed> $fields
     * @return array<string, mixed>|null
     */
    public function update(string $id, array $fields): ?array
    {
        return $this->mutate(static function (array $todos) use ($id, $fields): array {
            $updatedItem = null;

            foreach ($todos as &$todo) {
                if (($todo['id'] ?? '') !== $id) {
                    continue;
                }

                if (array_key_exists('title', $fields)) {
                    $title = trim((string) $fields['title']);
                    if ($title === '') {
                        throw new InvalidArgumentException('Task title cannot be empty.');
                    }
                    $titleLen = function_exists('mb_strlen') ? mb_strlen($title) : strlen($title);
                    if ($titleLen > 200) {
                        throw new InvalidArgumentException('Task title must be 200 characters or fewer.');
                    }
                    $todo['title'] = $title;
                }

                if (array_key_exists('completed', $fields)) {
                    $todo['completed'] = (bool) $fields['completed'];
                }

                if (array_key_exists('priority', $fields)) {
                    $priority = (string) $fields['priority'];
                    if (in_array($priority, ['low', 'medium', 'high'], true)) {
                        $todo['priority'] = $priority;
                    }
                }

                if (array_key_exists('dueDate', $fields)) {
                    $dueDate = $fields['dueDate'];
                    if ($dueDate === null || trim((string) $dueDate) === '') {
                        $todo['dueDate'] = null;
                    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) $dueDate))) {
                        $todo['dueDate'] = trim((string) $dueDate);
                    } else {
                        throw new InvalidArgumentException('Due date must be in YYYY-MM-DD format.');
                    }
                }

                $todo['updatedAt'] = gmdate('c');
                $updatedItem = $todo;
                break;
            }
            unset($todo);

            return ['todos' => $todos, 'result' => $updatedItem];
        });
    }

    public function delete(string $id): bool
    {
        return (bool) $this->mutate(static function (array $todos) use ($id): array {
            $before = count($todos);
            $filtered = array_filter($todos, static fn(array $todo): bool => ($todo['id'] ?? '') !== $id);
            return [
                'todos' => $filtered,
                'result' => count($filtered) < $before,
            ];
        });
    }

    public function clearCompleted(): int
    {
        return (int) $this->mutate(static function (array $todos): array {
            $before = count($todos);
            $remaining = array_filter($todos, static fn(array $todo): bool => empty($todo['completed']));
            return [
                'todos' => $remaining,
                'result' => $before - count($remaining),
            ];
        });
    }
}
