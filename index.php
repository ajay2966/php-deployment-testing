<?php

declare(strict_types=1);

require_once __DIR__ . '/src/TodoStore.php';

$store = new TodoStore();
$initialTodos = $store->all();
$initialTodosJson = json_encode($initialTodos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP To-Do List</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <main class="app-shell">
        <header class="app-header">
            <div>
                <p class="eyebrow">Task Manager</p>
                <h1>To-Do List</h1>
            </div>
            <div class="stats" aria-live="polite">
                <div class="stat">
                    <span class="stat-value" id="stat-total">0</span>
                    <span class="stat-label">Total</span>
                </div>
                <div class="stat">
                    <span class="stat-value" id="stat-active">0</span>
                    <span class="stat-label">Active</span>
                </div>
                <div class="stat">
                    <span class="stat-value" id="stat-completed">0</span>
                    <span class="stat-label">Done</span>
                </div>
            </div>
        </header>

        <section class="card">
            <form id="todo-form" class="todo-form" autocomplete="off">
                <div class="form-row">
                    <label class="sr-only" for="todo-title">Task title</label>
                    <input
                        type="text"
                        id="todo-title"
                        name="title"
                        placeholder="What needs to be done?"
                        maxlength="200"
                        required
                    >
                    <button type="submit" class="btn btn-primary" id="add-btn">Add Task</button>
                </div>
                <div class="form-meta">
                    <label class="meta-field">
                        <span>Priority</span>
                        <select id="todo-priority" name="priority">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </label>
                    <label class="meta-field">
                        <span>Due date</span>
                        <input type="date" id="todo-due-date" name="dueDate">
                    </label>
                </div>
            </form>

            <div id="error-banner" class="error-banner" role="alert" hidden></div>

            <div class="toolbar">
                <div class="filter-tabs" role="tablist" aria-label="Filter tasks">
                    <button type="button" class="tab active" data-filter="all" role="tab" aria-selected="true">All</button>
                    <button type="button" class="tab" data-filter="active" role="tab" aria-selected="false">Active</button>
                    <button type="button" class="tab" data-filter="completed" role="tab" aria-selected="false">Completed</button>
                </div>
                <div class="toolbar-actions">
                    <label class="sr-only" for="search-input">Search tasks</label>
                    <input type="search" id="search-input" class="search-input" placeholder="Search tasks...">
                    <button type="button" class="btn btn-ghost" id="clear-completed-btn" hidden>Clear completed</button>
                </div>
            </div>

            <ul id="todo-list" class="todo-list" aria-live="polite"></ul>

            <div id="empty-state" class="empty-state" hidden>
                <p id="empty-state-message">No tasks yet. Add your first task above!</p>
            </div>
        </section>
    </main>

    <script>
        window.__INITIAL_TODOS__ = <?= $initialTodosJson ?: '[]' ?>;
    </script>
    <script src="assets/app.js" defer></script>
</body>
</html>
