(() => {
    const API_URL = 'api.php';

    const state = {
        todos: Array.isArray(window.__INITIAL_TODOS__) ? window.__INITIAL_TODOS__ : [],
        filter: 'all',
        search: '',
        editingId: null,
    };

    const form = document.getElementById('todo-form');
    const titleInput = document.getElementById('todo-title');
    const priorityInput = document.getElementById('todo-priority');
    const dueDateInput = document.getElementById('todo-due-date');
    const addBtn = document.getElementById('add-btn');
    const listEl = document.getElementById('todo-list');
    const emptyStateEl = document.getElementById('empty-state');
    const emptyMessageEl = document.getElementById('empty-state-message');
    const errorBanner = document.getElementById('error-banner');
    const searchInput = document.getElementById('search-input');
    const clearCompletedBtn = document.getElementById('clear-completed-btn');
    const filterTabs = document.querySelectorAll('.tab');
    const statTotal = document.getElementById('stat-total');
    const statActive = document.getElementById('stat-active');
    const statCompleted = document.getElementById('stat-completed');

    function showError(message) {
        errorBanner.textContent = message;
        errorBanner.hidden = false;
    }

    function clearError() {
        errorBanner.textContent = '';
        errorBanner.hidden = true;
    }

    async function apiRequest(method, body = null, query = '') {
        clearError();
        const options = {
            method,
            headers: { 'Content-Type': 'application/json' },
        };
        if (body !== null) {
            options.body = JSON.stringify(body);
        }

        const response = await fetch(`${API_URL}${query}`, options);
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            throw new Error(data.error || `Request failed (${response.status})`);
        }
        return data;
    }

    function isOverdue(todo) {
        if (!todo.dueDate || todo.completed) {
            return false;
        }
        const today = new Date().toISOString().slice(0, 10);
        return todo.dueDate < today;
    }

    function getFilteredTodos() {
        const query = state.search.trim().toLowerCase();
        return state.todos.filter((todo) => {
            if (state.filter === 'active' && todo.completed) return false;
            if (state.filter === 'completed' && !todo.completed) return false;
            if (query && !todo.title.toLowerCase().includes(query)) return false;
            return true;
        });
    }

    function updateStats() {
        const total = state.todos.length;
        const completed = state.todos.filter((t) => t.completed).length;
        const active = total - completed;

        statTotal.textContent = String(total);
        statActive.textContent = String(active);
        statCompleted.textContent = String(completed);
        clearCompletedBtn.hidden = completed === 0;
    }

    function render() {
        updateStats();
        const filtered = getFilteredTodos();
        listEl.innerHTML = '';

        if (filtered.length === 0) {
            emptyStateEl.hidden = false;
            if (state.todos.length === 0) {
                emptyMessageEl.textContent = 'No tasks yet. Add your first task above!';
            } else if (state.search.trim() !== '') {
                emptyMessageEl.textContent = 'No tasks match your search.';
            } else if (state.filter === 'active') {
                emptyMessageEl.textContent = 'All caught up! No active tasks.';
            } else if (state.filter === 'completed') {
                emptyMessageEl.textContent = 'No completed tasks yet.';
            }
            return;
        }

        emptyStateEl.hidden = true;

        for (const todo of filtered) {
            const li = document.createElement('li');
            li.className = `todo-item${todo.completed ? ' completed' : ''}`;
            li.dataset.id = todo.id;

            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'todo-checkbox';
            checkbox.checked = Boolean(todo.completed);
            checkbox.setAttribute('aria-label', `Mark "${todo.title}" as ${todo.completed ? 'active' : 'completed'}`);
            checkbox.addEventListener('change', () => toggleTodo(todo.id, checkbox.checked));

            li.appendChild(checkbox);

            if (state.editingId === todo.id) {
                const editForm = document.createElement('form');
                editForm.className = 'edit-form';

                const input = document.createElement('input');
                input.type = 'text';
                input.className = 'edit-input';
                input.value = todo.title;
                input.maxLength = 200;
                input.required = true;

                const saveBtn = document.createElement('button');
                saveBtn.type = 'submit';
                saveBtn.className = 'icon-btn';
                saveBtn.textContent = 'Save';

                const cancelBtn = document.createElement('button');
                cancelBtn.type = 'button';
                cancelBtn.className = 'icon-btn';
                cancelBtn.textContent = 'Cancel';
                cancelBtn.addEventListener('click', () => {
                    state.editingId = null;
                    render();
                });

                editForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    await saveEdit(todo.id, input.value);
                });

                editForm.append(input, saveBtn, cancelBtn);
                li.appendChild(editForm);

                requestAnimationFrame(() => {
                    input.focus();
                    input.select();
                });
            } else {
                const content = document.createElement('div');
                content.className = 'todo-content';

                const titleEl = document.createElement('p');
                titleEl.className = 'todo-title';
                titleEl.textContent = todo.title;
                content.appendChild(titleEl);

                const meta = document.createElement('div');
                meta.className = 'todo-meta';

                const priority = ['low', 'medium', 'high'].includes(todo.priority) ? todo.priority : 'medium';
                const badge = document.createElement('span');
                badge.className = `badge badge-${priority}`;
                badge.textContent = priority;
                meta.appendChild(badge);

                if (todo.dueDate) {
                    const due = document.createElement('span');
                    const overdue = isOverdue(todo);
                    due.className = `due-date${overdue ? ' overdue' : ''}`;
                    due.textContent = overdue ? `Overdue: ${todo.dueDate}` : `Due: ${todo.dueDate}`;
                    meta.appendChild(due);
                }

                content.appendChild(meta);
                li.appendChild(content);

                const actions = document.createElement('div');
                actions.className = 'todo-actions';

                const editBtn = document.createElement('button');
                editBtn.type = 'button';
                editBtn.className = 'icon-btn';
                editBtn.textContent = 'Edit';
                editBtn.addEventListener('click', () => {
                    state.editingId = todo.id;
                    render();
                });

                const deleteBtn = document.createElement('button');
                deleteBtn.type = 'button';
                deleteBtn.className = 'icon-btn delete';
                deleteBtn.textContent = 'Delete';
                deleteBtn.addEventListener('click', () => deleteTodo(todo.id));

                actions.append(editBtn, deleteBtn);
                li.appendChild(actions);
            }

            listEl.appendChild(li);
        }
    }

    async function addTodo(event) {
        event.preventDefault();
        const title = titleInput.value.trim();
        if (!title) return;

        addBtn.disabled = true;
        try {
            const { todo } = await apiRequest('POST', {
                title,
                priority: priorityInput.value,
                dueDate: dueDateInput.value || null,
            });
            state.todos.unshift(todo);
            titleInput.value = '';
            dueDateInput.value = '';
            priorityInput.value = 'medium';
            render();
            titleInput.focus();
        } catch (error) {
            showError(error.message);
        } finally {
            addBtn.disabled = false;
        }
    }

    async function toggleTodo(id, completed) {
        try {
            const { todo } = await apiRequest('PATCH', { id, completed });
            state.todos = state.todos.map((item) => (item.id === id ? todo : item));
            render();
        } catch (error) {
            showError(error.message);
            render();
        }
    }

    async function saveEdit(id, newTitle) {
        const trimmed = newTitle.trim();
        if (!trimmed) {
            showError('Task title cannot be empty.');
            return;
        }
        try {
            const { todo } = await apiRequest('PATCH', { id, title: trimmed });
            state.todos = state.todos.map((item) => (item.id === id ? todo : item));
            state.editingId = null;
            render();
        } catch (error) {
            showError(error.message);
        }
    }

    async function deleteTodo(id) {
        try {
            await apiRequest('DELETE', null, `?id=${encodeURIComponent(id)}`);
            state.todos = state.todos.filter((item) => item.id !== id);
            render();
        } catch (error) {
            showError(error.message);
        }
    }

    async function clearCompleted() {
        clearCompletedBtn.disabled = true;
        try {
            const { todos } = await apiRequest('POST', { action: 'clear_completed' });
            state.todos = todos;
            render();
        } catch (error) {
            showError(error.message);
        } finally {
            clearCompletedBtn.disabled = false;
        }
    }

    form.addEventListener('submit', addTodo);
    clearCompletedBtn.addEventListener('click', clearCompleted);

    searchInput.addEventListener('input', (event) => {
        state.search = event.target.value;
        render();
    });

    filterTabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            state.filter = tab.dataset.filter;
            filterTabs.forEach((btn) => {
                const isActive = btn === tab;
                btn.classList.toggle('active', isActive);
                btn.setAttribute('aria-selected', String(isActive));
            });
            render();
        });
    });

    render();
})();
