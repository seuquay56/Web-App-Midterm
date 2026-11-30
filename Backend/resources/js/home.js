const token = localStorage.getItem('token');
const messageElement = document.getElementById('appMessage');
const notesList = document.getElementById('notesList');
const noteForm = document.getElementById('noteForm');
let messageTimeoutId;

if (!token) {
    window.location.replace('/login');
}

function showMessage(message, type) {
    messageElement.textContent = message;
    messageElement.className = `alert alert-${type}`;
    window.clearTimeout(messageTimeoutId);
    messageTimeoutId = window.setTimeout(() => {
        messageElement.classList.add('d-none');
    }, 3000);
}

async function apiRequest(url, options = {}) {
    const headers = {
        Accept: 'application/json',
        Authorization: `Bearer ${token}`,
        ...options.headers
    };

    if (options.body) {
        headers['Content-Type'] = 'application/json';
    }

    const response = await fetch(url, { ...options, headers });
    const result = await response.json();

    if (response.status === 401) {
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        window.location.replace('/login');
        throw new Error('Your session expired. Please sign in again.');
    }

    if (!response.ok) {
        throw new Error(result.message || 'The request could not be completed.');
    }

    return result;
}

function renderNotes(notes) {
    notesList.replaceChildren();

    if (notes.length === 0) {
        const emptyState = document.createElement('p');
        emptyState.className = 'text-secondary';
        emptyState.textContent = 'No notes yet.';
        notesList.append(emptyState);
        return;
    }

    notes.forEach((note) => {
        const card = document.createElement('article');
        card.className = 'card bg-dark border-secondary p-3';

        const noteDetails = document.createElement('div');
        const title = document.createElement('h2');
        title.className = 'h5 note-title';
        title.textContent = note.title;

        const content = document.createElement('p');
        content.className = 'text-secondary mb-3';
        content.textContent = note.content;

        const actions = document.createElement('div');
        actions.className = 'd-flex gap-2';

        const editButton = document.createElement('button');
        editButton.type = 'button';
        editButton.className = 'btn btn-sm btn-outline-light';
        editButton.textContent = 'Edit';

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.className = 'btn btn-sm btn-outline-danger align-self-start';
        removeButton.textContent = 'Delete';
        removeButton.addEventListener('click', async () => {
            try {
                await apiRequest(`/api/notes/${note.id}`, { method: 'DELETE' });
                await loadNotes();
                showMessage('Note deleted.', 'success');
            } catch (error) {
                showMessage(error.message, 'danger');
            }
        });

        const editForm = document.createElement('form');
        editForm.className = 'd-grid gap-2 d-none';

        const titleInput = document.createElement('input');
        titleInput.type = 'text';
        titleInput.name = 'title';
        titleInput.className = 'form-control';
        titleInput.maxLength = 255;
        titleInput.placeholder = 'Title';
        titleInput.setAttribute('aria-label', 'Title');
        titleInput.value = note.title;
        titleInput.required = true;

        const contentInput = document.createElement('textarea');
        contentInput.name = 'content';
        contentInput.className = 'form-control';
        contentInput.rows = 4;
        contentInput.placeholder = 'Content';
        contentInput.setAttribute('aria-label', 'Content');
        contentInput.value = note.content;
        contentInput.required = true;

        const editActions = document.createElement('div');
        editActions.className = 'd-flex gap-2';

        const saveButton = document.createElement('button');
        saveButton.type = 'submit';
        saveButton.className = 'btn btn-sm btn-gc-primary';
        saveButton.textContent = 'Save changes';

        const cancelButton = document.createElement('button');
        cancelButton.type = 'button';
        cancelButton.className = 'btn btn-sm btn-outline-light';
        cancelButton.textContent = 'Cancel';
        cancelButton.addEventListener('click', () => {
            editForm.classList.add('d-none');
            noteDetails.classList.remove('d-none');
        });

        editButton.addEventListener('click', () => {
            noteDetails.classList.add('d-none');
            editForm.classList.remove('d-none');
            titleInput.focus();
        });

        editForm.addEventListener('submit', async (event) => {
            event.preventDefault();

            try {
                await apiRequest(`/api/notes/${note.id}`, {
                    method: 'PUT',
                    body: JSON.stringify({
                        title: titleInput.value,
                        content: contentInput.value
                    })
                });
                await loadNotes();
                showMessage('Note updated.', 'success');
            } catch (error) {
                showMessage(error.message, 'danger');
            }
        });

        noteDetails.append(title, content);
        actions.append(editButton, removeButton);
        noteDetails.append(actions);
        editActions.append(saveButton, cancelButton);
        editForm.append(titleInput, contentInput, editActions);
        card.append(noteDetails, editForm);
        notesList.append(card);
    });
}

async function loadNotes() {
    const notes = await apiRequest('/api/notes');
    renderNotes(notes);
}

async function initialize() {
    if (!token) {
        return;
    }

    try {
        const result = await apiRequest('/api/user');
        document.getElementById('currentUser').textContent =
            `${result.user.name} (${result.user.email})`;
        await loadNotes();
    } catch (error) {
        showMessage(error.message, 'danger');
    }
}

noteForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    const formData = new FormData(noteForm);

    try {
        await apiRequest('/api/notes', {
            method: 'POST',
            body: JSON.stringify({
                title: formData.get('title'),
                content: formData.get('content')
            })
        });
        noteForm.reset();
        await loadNotes();
        showMessage('Note created.', 'success');
    } catch (error) {
        showMessage(error.message, 'danger');
    }
});

document.getElementById('logoutButton').addEventListener('click', async () => {
    try {
        await apiRequest('/api/logout', { method: 'POST' });
    } catch (error) {
        showMessage(`Unable to sign out: ${error.message}`, 'danger');
        return;
    }

    localStorage.removeItem('token');
    localStorage.removeItem('user');
    window.location.replace('/login');
});

initialize();
