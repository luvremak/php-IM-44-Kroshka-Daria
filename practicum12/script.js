const results = document.getElementById('results');
const needsWater = document.getElementById('needsWater');
const searchInput = document.getElementById('search');
const addForm = document.getElementById('addForm');
const formMessage = document.getElementById('formMessage');
const lastWateredInput = document.getElementById('last_watered_at');
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

let lastRequestId = 0;

function escapeHtml(value) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return String(value).replace(/[&<>"']/g, (char) => map[char]);
}

function formatDate(date) {
    const [year, month, day] = date.split('-');
    return `${day}.${month}.${year}`;
}

function getToday() {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${now.getFullYear()}-${month}-${day}`;
}

async function fetchJson(url, options) {
    const response = await fetch(url, options);
    const data = await response.json().catch(() => null);

    if (!response.ok) {
        const error = new Error(data && data.error ? data.error : `Помилка сервера (${response.status})`);
        error.data = data;
        throw error;
    }

    return data;
}

function errorText(error) {
    if (error instanceof TypeError) {
        return 'Немає з\'єднання з сервером';
    }
    return error.message;
}

function showMessage(container, text, type = '') {
    container.innerHTML = `<p class="message ${type}">${escapeHtml(text)}</p>`;
}

function rowHtml(plant) {
    const label = plant.needs_water ? ' <span class="label label--water">Потребує поливу</span>' : '';
    return `
        <tr data-id="${plant.id}">
            <td>${escapeHtml(plant.name)}${label}</td>
            <td>${plant.watering_interval_days} дн.</td>
            <td>${formatDate(plant.last_watered_at)}</td>
            <td>${formatDate(plant.next_watering_at)}</td>
        </tr>
    `;
}

function renderTable(plants) {
    if (plants.length === 0) {
        showMessage(results, 'Нічого не знайдено');
        return;
    }

    results.innerHTML = `
        <table id="plantsTable">
            <thead>
                <tr>
                    <th>Назва</th>
                    <th>Інтервал</th>
                    <th>Останній полив</th>
                    <th>Наступний полив</th>
                </tr>
            </thead>
            <tbody>${plants.map(rowHtml).join('')}</tbody>
        </table>
    `;
}

function cardHtml(plant) {
    return `
        <li class="plant" data-id="${plant.id}">
            <span>
                <span class="plant__name">${escapeHtml(plant.name)}</span>
                <span class="plant__meta">мала бути полита ${formatDate(plant.next_watering_at)}</span>
            </span>
            <button type="button" class="btn btn--leaf" data-water="${plant.id}">Полито</button>
        </li>
    `;
}

function renderNeeds(plants) {
    const list = plants.filter((plant) => plant.needs_water);

    if (list.length === 0) {
        showMessage(needsWater, 'Усі рослини политі');
        return;
    }

    needsWater.innerHTML = `<ul class="plants">${list.map(cardHtml).join('')}</ul>`;
}

function loadPlants(query = '') {
    const requestId = ++lastRequestId;
    const url = query === '' ? 'api_list.php' : `api_list.php?q=${encodeURIComponent(query)}`;

    fetchJson(url)
        .then((plants) => {
            if (requestId === lastRequestId) {
                renderTable(plants);
            }
        })
        .catch((error) => {
            if (requestId === lastRequestId) {
                showMessage(results, errorText(error), 'message--error');
            }
        });
}

function loadNeeds() {
    fetchJson('api_list.php')
        .then(renderNeeds)
        .catch((error) => showMessage(needsWater, errorText(error), 'message--error'));
}

searchInput.addEventListener('input', () => {
    loadPlants(searchInput.value.trim());
});

needsWater.addEventListener('click', (event) => {
    const button = event.target.closest('[data-water]');
    if (!button) {
        return;
    }

    button.disabled = true;
    const body = new FormData();
    body.append('id', button.dataset.water);

    fetchJson('api_water.php', { method: 'POST', body, headers: { 'X-CSRF-Token': csrfToken } })
        .then((plant) => {
            button.closest('.plant').remove();
            if (!needsWater.querySelector('.plant')) {
                showMessage(needsWater, 'Усі рослини политі');
            }

            const row = results.querySelector(`tr[data-id="${plant.id}"]`);
            if (row) {
                row.outerHTML = rowHtml(plant);
            }

            window.plantChart?.refresh();
        })
        .catch((error) => {
            button.disabled = false;
            needsWater.insertAdjacentHTML('afterbegin', `<p class="message message--error">${escapeHtml(errorText(error))}</p>`);
        });
});

addForm.addEventListener('submit', (event) => {
    event.preventDefault();

    fetchJson('api_add.php', { method: 'POST', body: new FormData(addForm), headers: { 'X-CSRF-Token': csrfToken } })
        .then((plant) => {
            addForm.reset();
            formMessage.className = 'message message--ok';
            formMessage.textContent = `Рослину «${plant.name}» додано`;
            formMessage.hidden = false;

            const query = searchInput.value.trim().toLowerCase();
            if (query === '' || plant.name.toLowerCase().includes(query)) {
                const tbody = results.querySelector('#plantsTable tbody');
                if (tbody) {
                    tbody.insertAdjacentHTML('beforeend', rowHtml(plant));
                } else {
                    renderTable([plant]);
                }
            }

            if (plant.needs_water) {
                const list = needsWater.querySelector('.plants');
                if (list) {
                    list.insertAdjacentHTML('beforeend', cardHtml(plant));
                } else {
                    renderNeeds([plant]);
                }
            }

            window.plantChart?.refresh();
        })
        .catch((error) => {
            const errors = error.data && error.data.errors ? Object.values(error.data.errors) : [errorText(error)];
            formMessage.className = 'message message--error';
            formMessage.textContent = errors.join('. ');
            formMessage.hidden = false;
        });
});

lastWateredInput.max = getToday();
loadPlants();
loadNeeds();
