# PHP To-Do List

A lightweight, deployment-ready PHP To-Do List web application with JSON file persistence (no external database required).

## Features

- Add tasks with **priority** (`Low`, `Medium`, `High`) and optional **due date**
- Mark tasks complete / active
- Inline task editing and deletion
- Filter by **All**, **Active**, or **Completed**
- Live search and **Clear completed** action
- Overdue date indicator and live task counters
- File-locked JSON storage (`data/todos.json`) via `src/TodoStore.php`
- REST-style JSON API (`api.php`)

## Project Structure

```text
.
├── index.php           # Main application UI
├── api.php             # JSON API (GET, POST, PATCH, DELETE)
├── src/
│   └── TodoStore.php   # File-backed storage and validation
├── assets/
│   ├── style.css       # Responsive UI styles
│   └── app.js          # Frontend interactivity
├── data/               # Stores todos.json at runtime
├── Dockerfile          # PHP 8.3 + Apache container image
└── docker-compose.yml  # Local/production Docker Compose setup
```

## Running the Project

### Option 1: PHP Built-in Server (PHP 8.0+)

```bash
php -S localhost:8080
```

Then open [http://localhost:8080](http://localhost:8080).

### Option 2: Docker Compose

```bash
docker compose up --build
```

Then open [http://localhost:8080](http://localhost:8080).
