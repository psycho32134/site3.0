// ============================================
// ФАЙЛ: js/script.js
// ============================================

// Хранилище состояний форм
let formStates = {};

// Функция сохранения состояния формы
function saveFormState(formId, isDirty = true) {
    formStates[formId] = isDirty;
}

// Функция проверки, есть ли несохранённые изменения
function isFormDirty(formId) {
    return formStates[formId] === true;
}

// Функция сброса состояния формы
function resetFormState(formId) {
    formStates[formId] = false;
}

// Отслеживание изменений в полях формы
function trackFormChanges(formId) {
    const form = document.getElementById(formId);
    if (!form) return;
    
    const inputs = form.querySelectorAll('input, textarea, select');
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            saveFormState(formId, true);
        });
        input.addEventListener('change', function() {
            saveFormState(formId, true);
        });
    });
    
    // Сброс состояния при отправке формы
    form.addEventListener('submit', function() {
        resetFormState(formId);
    });
}

// Функция открытия модального окна
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('active');
        // Сбрасываем состояние формы при открытии
        if (modalId === 'teamModal') resetFormState('teamForm');
        if (modalId === 'taskModal') resetFormState('taskForm');
        if (modalId === 'personalTaskModal') resetFormState('personalTaskForm');
        if (modalId === 'editTaskModal') resetFormState('editTaskForm');
    }
}

// Функция закрытия модального окна с проверкой
function closeModal(modalId) {
    let formId = null;
    
    if (modalId === 'teamModal') formId = 'teamForm';
    else if (modalId === 'taskModal') formId = 'taskForm';
    else if (modalId === 'personalTaskModal') formId = 'personalTaskForm';
    else if (modalId === 'editTaskModal') formId = 'editTaskForm';
    
    // Проверяем, есть ли несохранённые изменения
    if (formId && isFormDirty(formId)) {
        if (confirm('У вас есть несохранённые изменения. Вы уверены, что хотите закрыть окно без сохранения?')) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.classList.remove('active');
                resetFormState(formId);
                // Очищаем форму
                const form = document.getElementById(formId);
                if (form) form.reset();
            }
        }
    } else {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('active');
            if (formId) resetFormState(formId);
        }
    }
}

// Настройка закрытия при клике вне окна
function setupModalCloseOnOutsideClick() {
    window.onclick = function(event) {
        if (event.target.classList && event.target.classList.contains('modal')) {
            const modalId = event.target.id;
            let formId = null;
            
            if (modalId === 'teamModal') formId = 'teamForm';
            else if (modalId === 'taskModal') formId = 'taskForm';
            else if (modalId === 'personalTaskModal') formId = 'personalTaskForm';
            else if (modalId === 'editTaskModal') formId = 'editTaskForm';
            
            // Проверяем, есть ли несохранённые изменения
            if (formId && isFormDirty(formId)) {
                if (confirm('У вас есть несохранённые изменения. Вы уверены, что хотите закрыть окно без сохранения?')) {
                    event.target.classList.remove('active');
                    resetFormState(formId);
                    const form = document.getElementById(formId);
                    if (form) form.reset();
                }
            } else {
                event.target.classList.remove('active');
                if (formId) resetFormState(formId);
            }
        }
    };
}

function switchTab(tabName) {
    window.location.href = 'dashboard.php?tab=' + tabName;
}

function selectTeam(teamId) {
    window.location.href = 'dashboard.php?team_id=' + teamId + '&tab=teams';
}

// AJAX обновление статуса задачи команды
function updateTaskStatusAjax(taskId, newStatus, teamId, cardElement) {
    fetch('dashboard.php?ajax_update_task_status=1&task_id=' + taskId + '&new_status=' + newStatus + '&team_id=' + teamId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let targetColumn = document.querySelector('.column[data-status="' + newStatus + '"] .task-list');
                if (targetColumn && cardElement) {
                    const newCard = createTaskCard(cardElement, newStatus, taskId, 'team', teamId);
                    targetColumn.appendChild(newCard);
                    cardElement.remove();
                    updateTaskCounts();
                    
                    // Применяем текущую сортировку после перемещения
                    const sortBy = document.getElementById('teamSortBy')?.value;
                    const sortOrder = document.getElementById('teamSortOrder')?.value;
                    if (sortBy && sortBy !== '') {
                        sortTasks(targetColumn.id, sortBy, sortOrder);
                    }
                }
            }
        })
        .catch(error => console.error('Ошибка:', error));
}

// AJAX обновление статуса личной задачи
function updatePersonalTaskStatusAjax(taskId, newStatus, cardElement) {
    fetch('dashboard.php?ajax_update_personal_status=1&task_id=' + taskId + '&new_status=' + newStatus)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let targetColumn = document.querySelector('.column[data-status="' + newStatus + '"] .task-list');
                if (targetColumn && cardElement) {
                    const newCard = createTaskCard(cardElement, newStatus, taskId, 'personal', null);
                    targetColumn.appendChild(newCard);
                    cardElement.remove();
                    updateTaskCounts();
                    
                    // Применяем текущую сортировку после перемещения
                    const sortBy = document.getElementById('personalSortBy')?.value;
                    const sortOrder = document.getElementById('personalSortOrder')?.value;
                    if (sortBy && sortBy !== '') {
                        sortTasks(targetColumn.id, sortBy, sortOrder);
                    }
                }
            }
        })
        .catch(error => console.error('Ошибка:', error));
}

function createTaskCard(oldCard, status, taskId, type, teamId) {
    const title = oldCard.querySelector('.task-title')?.innerText || '';
    const description = oldCard.querySelector('.task-description')?.innerText || '';
    const dueDate = oldCard.querySelector('.task-footer span:first-child')?.innerText || 'Без срока';
    const priorityText = oldCard.querySelector('.task-priority')?.innerText || '🟡 Средний';
    
    const newCard = document.createElement('div');
    newCard.className = 'task-card';
    newCard.setAttribute('draggable', 'true');
    newCard.setAttribute('data-task-id', taskId);
    
    let priorityValue = 2;
    if (priorityText.includes('🔴')) priorityValue = 1;
    else if (priorityText.includes('🟢')) priorityValue = 3;
    
    let priorityClassValue = 'medium';
    if (priorityValue === 1) priorityClassValue = 'high';
    else if (priorityValue === 3) priorityClassValue = 'low';
    
    newCard.innerHTML = `
        <div class="task-header">
            <span class="task-title">${escapeHtml(title)}</span>
            <span class="task-priority priority-${priorityClassValue}">${priorityText}</span>
        </div>
        <p class="task-description">${escapeHtml(description)}</p>
        <div class="task-footer">
            <span>${dueDate}</span>
        </div>
        <div class="task-actions"></div>
    `;
    
    const actionsDiv = newCard.querySelector('.task-actions');
    let buttonsHtml = '';
    
    if (type === 'personal') {
        if (status === 'pending') {
            buttonsHtml = `
                <button class="btn-small" onclick="openEditTaskModal(${taskId}, 'personal')">✏ Редактировать</button>
                <button class="btn-small" onclick="updatePersonalTaskStatusAjax(${taskId}, 'in_progress', this.parentElement.parentElement)">▶ В работу</button>
                <button class="btn-small btn-danger" onclick="deletePersonalTask(${taskId})">🗑 Удалить</button>
            `;
        } else if (status === 'in_progress') {
            buttonsHtml = `
                <button class="btn-small" onclick="openEditTaskModal(${taskId}, 'personal')">✏ Редактировать</button>
                <button class="btn-small" onclick="updatePersonalTaskStatusAjax(${taskId}, 'completed', this.parentElement.parentElement)">✅ Завершить</button>
                <button class="btn-small" onclick="updatePersonalTaskStatusAjax(${taskId}, 'pending', this.parentElement.parentElement)">◀ Назад</button>
                <button class="btn-small btn-danger" onclick="deletePersonalTask(${taskId})">🗑 Удалить</button>
            `;
        } else if (status === 'completed') {
            buttonsHtml = `
                <button class="btn-small" onclick="openEditTaskModal(${taskId}, 'personal')">✏ Редактировать</button>
                <button class="btn-small" onclick="updatePersonalTaskStatusAjax(${taskId}, 'in_progress', this.parentElement.parentElement)">🔄 Вернуть</button>
                <button class="btn-small btn-danger" onclick="deletePersonalTask(${taskId})">🗑 Удалить</button>
            `;
        }
    } else {
        if (status === 'pending') {
            buttonsHtml = `
                <button class="btn-small" onclick="openEditTaskModal(${taskId}, 'team')">✏ Редактировать</button>
                <button class="btn-small" onclick="updateTaskStatusAjax(${taskId}, 'in_progress', '${teamId}', this.parentElement.parentElement)">▶ В работу</button>
                <button class="btn-small btn-danger" onclick="deleteTask(${taskId}, '${teamId}')">🗑 Удалить</button>
            `;
        } else if (status === 'in_progress') {
            buttonsHtml = `
                <button class="btn-small" onclick="openEditTaskModal(${taskId}, 'team')">✏ Редактировать</button>
                <button class="btn-small" onclick="updateTaskStatusAjax(${taskId}, 'completed', '${teamId}', this.parentElement.parentElement)">✅ Завершить</button>
                <button class="btn-small" onclick="updateTaskStatusAjax(${taskId}, 'pending', '${teamId}', this.parentElement.parentElement)">◀ Назад</button>
                <button class="btn-small btn-danger" onclick="deleteTask(${taskId}, '${teamId}')">🗑 Удалить</button>
            `;
        } else if (status === 'completed') {
            buttonsHtml = `
                <button class="btn-small" onclick="openEditTaskModal(${taskId}, 'team')">✏ Редактировать</button>
                <button class="btn-small" onclick="updateTaskStatusAjax(${taskId}, 'in_progress', '${teamId}', this.parentElement.parentElement)">🔄 Вернуть</button>
                <button class="btn-small btn-danger" onclick="deleteTask(${taskId}, '${teamId}')">🗑 Удалить</button>
            `;
        }
    }
    
    actionsDiv.innerHTML = buttonsHtml;
    attachDragHandlers(newCard);
    return newCard;
}

function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function updateTaskCounts() {
    const columns = document.querySelectorAll('.column');
    columns.forEach(column => {
        const taskList = column.querySelector('.task-list');
        const taskCount = taskList ? taskList.children.length : 0;
        const countSpan = column.querySelector('.task-count');
        if (countSpan) {
            countSpan.textContent = taskCount;
        }
    });
}

function attachDragHandlers(card) {
    card.setAttribute('draggable', 'true');
    card.addEventListener('dragstart', function(e) {
        draggedItem = this;
        this.classList.add('dragging');
        e.dataTransfer.setData('text/plain', this.dataset.taskId);
        e.dataTransfer.effectAllowed = 'move';
    });
    card.addEventListener('dragend', function(e) {
        this.classList.remove('dragging');
        draggedItem = null;
    });
}

function updateTaskStatus(taskId, newStatus, teamId) {
    window.location.href = 'dashboard.php?update_task_status=1&task_id=' + taskId + '&new_status=' + newStatus + '&team_id=' + teamId + '&tab=teams';
}

function updatePersonalTaskStatus(taskId, newStatus) {
    window.location.href = 'dashboard.php?update_personal_status=1&task_id=' + taskId + '&new_status=' + newStatus + '&tab=personal';
}

function deleteTask(taskId, teamId) {
    if (confirm('Удалить эту задачу?')) {
        window.location.href = 'dashboard.php?delete_task=' + taskId + '&team_id=' + teamId + '&tab=teams';
    }
}

function deletePersonalTask(taskId) {
    if (confirm('Удалить эту задачу?')) {
        window.location.href = 'dashboard.php?delete_personal_task=' + taskId + '&tab=personal';
    }
}

function openEditTaskModal(taskId, type) {
    fetch('dashboard.php?get_task_data=1&task_id=' + taskId + '&type=' + type)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('edit_task_id').value = data.task.id;
                document.getElementById('edit_task_title').value = data.task.title;
                document.getElementById('edit_task_description').value = data.task.description || '';
                document.getElementById('edit_task_priority').value = data.task.priority;
                
                // Форматирование даты для datetime-local (YYYY-MM-DDThh:mm)
                if (data.task.due_date) {
                    // Преобразуем дату из формата "2026-06-15 14:30:00" в "2026-06-15T14:30"
                    let dueDateStr = data.task.due_date;
                    dueDateStr = dueDateStr.replace(' ', 'T');
                    dueDateStr = dueDateStr.substring(0, 16);
                    document.getElementById('edit_task_due_date').value = dueDateStr;
                } else {
                    document.getElementById('edit_task_due_date').value = '';
                }
                
                resetFormState('editTaskForm');
                openModal('editTaskModal');
                trackFormChanges('editTaskForm');
            } else {
                alert('Ошибка загрузки данных задачи');
            }
        })
        .catch(error => {
            console.error('Ошибка:', error);
            alert('Ошибка загрузки данных задачи');
        });
}

let draggedItem = null;

function setupDragAndDrop() {
    document.removeEventListener('dragstart', handleDragStart);
    document.removeEventListener('dragend', handleDragEnd);
    document.removeEventListener('dragover', handleDragOver);
    document.removeEventListener('drop', handleDrop);
    
    document.addEventListener('dragstart', handleDragStart);
    document.addEventListener('dragend', handleDragEnd);
    document.addEventListener('dragover', handleDragOver);
    document.addEventListener('drop', handleDrop);
}

function handleDragStart(e) {
    if (e.target.classList && e.target.classList.contains('task-card')) {
        draggedItem = e.target;
        draggedItem.classList.add('dragging');
        e.dataTransfer.setData('text/plain', draggedItem.dataset.taskId);
        e.dataTransfer.effectAllowed = 'move';
    }
}

function handleDragEnd(e) {
    if (draggedItem) {
        draggedItem.classList.remove('dragging');
        draggedItem = null;
    }
}

function handleDragOver(e) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'move';
}

function handleDrop(e) {
    e.preventDefault();
    
    let dropTarget = e.target.closest('.task-list');
    if (!dropTarget || !draggedItem) return;
    
    const taskId = draggedItem.dataset.taskId;
    if (!taskId) return;
    
    const newStatus = dropTarget.dataset.status;
    if (!newStatus) return;
    
    const currentColumn = draggedItem.closest('.column');
    const currentStatus = currentColumn ? currentColumn.dataset.status : null;
    
    if (currentStatus === newStatus) return;
    
    const isPersonalTab = window.location.href.indexOf('tab=personal') !== -1;
    
    if (isPersonalTab) {
        updatePersonalTaskStatusAjax(taskId, newStatus, draggedItem);
    } else {
        const teamIdElement = document.querySelector('[data-team-id]');
        const teamId = teamIdElement ? teamIdElement.dataset.teamId : '';
        updateTaskStatusAjax(taskId, newStatus, teamId, draggedItem);
    }
}

function validateRegistrationForm() {
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    if (password && confirmPassword) {
        if (password.value !== confirmPassword.value) {
            alert('Пароли не совпадают');
            return false;
        }
        if (password.value.length < 6) {
            alert('Пароль должен содержать минимум 6 символов');
            return false;
        }
    }
    return true;
}

function validateTeamForm() {
    const teamName = document.getElementById('team_name');
    if (teamName && teamName.value.trim() === '') {
        alert('Введите название команды');
        return false;
    }
    return true;
}

function validateTaskForm() {
    const taskTitle = document.getElementById('task_title');
    if (taskTitle && taskTitle.value.trim() === '') {
        alert('Введите название задачи');
        return false;
    }
    return true;
}

document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded');
    loadSavedTheme();
    setupModalCloseOnOutsideClick();
    
    // Назначаем глобальные функции
    window.updateTaskStatusAjax = updateTaskStatusAjax;
    window.updatePersonalTaskStatusAjax = updatePersonalTaskStatusAjax;
    window.deleteTask = deleteTask;
    window.deletePersonalTask = deletePersonalTask;
    window.openEditTaskModal = openEditTaskModal;
    window.updateTaskStatus = updateTaskStatus;
    window.updatePersonalTaskStatus = updatePersonalTaskStatus;
    window.closeModal = closeModal;
    
    // Настраиваем отслеживание изменений для всех форм
    trackFormChanges('teamForm');
    trackFormChanges('taskForm');
    trackFormChanges('personalTaskForm');
    trackFormChanges('editTaskForm');
    
    if (document.querySelector('.task-card')) {
        setupDragAndDrop();
    }
});

function toggleTheme() {
    const body = document.body;
    const toggleBtn = document.getElementById('themeToggle');
    
    if (body.classList.contains('dark-theme')) {
        body.classList.remove('dark-theme');
        localStorage.setItem('theme', 'light');
        if (toggleBtn) toggleBtn.innerHTML = '🌙 Темная';
    } else {
        body.classList.add('dark-theme');
        localStorage.setItem('theme', 'dark');
        if (toggleBtn) toggleBtn.innerHTML = '☀️ Светлая';
    }
}

function loadSavedTheme() {
    const savedTheme = localStorage.getItem('theme');
    const toggleBtn = document.getElementById('themeToggle');
    
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-theme');
        if (toggleBtn) toggleBtn.innerHTML = '☀️ Светлая';
    } else {
        document.body.classList.remove('dark-theme');
        if (toggleBtn) toggleBtn.innerHTML = '🌙 Темная';
    }
}

// Функция проверки, что дата не в прошлом
function isDateValid(dateTimeString) {
    if (!dateTimeString) return true; // Пустое поле - допустимо
    
    const selectedDate = new Date(dateTimeString);
    const now = new Date();
    
    // Сравниваем миллисекунды
    return selectedDate >= now;
}

// Валидация формы создания задачи
function validateTaskFormWithDate() {
    const taskTitle = document.getElementById('task_title');
    if (taskTitle && taskTitle.value.trim() === '') {
        alert('Введите название задачи');
        return false;
    }
    
    const dueDate = document.getElementById('due_date');
    if (dueDate && dueDate.value) {
        if (!isDateValid(dueDate.value)) {
            alert('Срок выполнения не может быть в прошлом. Укажите текущую или будущую дату и время.');
            return false;
        }
    }
    
    return true;
}

// Валидация формы создания личной задачи
function validatePersonalTaskFormWithDate() {
    const taskTitle = document.getElementById('personal_task_title');
    if (taskTitle && taskTitle.value.trim() === '') {
        alert('Введите название задачи');
        return false;
    }
    
    const dueDate = document.getElementById('due_date');
    if (dueDate && dueDate.value) {
        if (!isDateValid(dueDate.value)) {
            alert('Срок выполнения не может быть в прошлом. Укажите текущую или будущую дату и время.');
            return false;
        }
    }
    
    return true;
}

// Валидация формы редактирования задачи
function validateEditTaskFormWithDate() {
    const taskTitle = document.getElementById('edit_task_title');
    if (taskTitle && taskTitle.value.trim() === '') {
        alert('Введите название задачи');
        return false;
    }
    
    const dueDate = document.getElementById('edit_task_due_date');
    if (dueDate && dueDate.value) {
        if (!isDateValid(dueDate.value)) {
            alert('Срок выполнения не может быть в прошлом. Укажите текущую или будущую дату и время.');
            return false;
        }
    }
    
    return true;
}

// ========== СОРТИРОВКА ЗАДАЧ ==========

// Функция сортировки задач в контейнере
function sortTasks(containerId, sortBy, sortOrder = 'asc') {
    const container = document.getElementById(containerId);
    if (!container) return;
    
    const tasks = Array.from(container.children);
    
    tasks.sort((a, b) => {
        let valA, valB;
        
        if (sortBy === 'priority') {
            // Получаем значение приоритета
            const priorityTextA = a.querySelector('.task-priority')?.innerText || '';
            const priorityTextB = b.querySelector('.task-priority')?.innerText || '';
            
            valA = getPriorityValue(priorityTextA);
            valB = getPriorityValue(priorityTextB);
        } else if (sortBy === 'due_date') {
            // Получаем дату
            const dateTextA = a.querySelector('.task-footer span:first-child')?.innerText || '';
            const dateTextB = b.querySelector('.task-footer span:first-child')?.innerText || '';
            
            valA = parseDateFromString(dateTextA);
            valB = parseDateFromString(dateTextB);
        } else {
            return 0;
        }
        
        if (sortOrder === 'asc') {
            return valA - valB;
        } else {
            return valB - valA;
        }
    });
    
    // Перемещаем отсортированные задачи в контейнер
    tasks.forEach(task => container.appendChild(task));
}

// Получение числового значения приоритета
function getPriorityValue(priorityText) {
    if (priorityText.includes('🔴') || priorityText.includes('Высокий')) {
        return 1; // Высокий
    } else if (priorityText.includes('🟡') || priorityText.includes('Средний')) {
        return 2; // Средний
    } else if (priorityText.includes('🟢') || priorityText.includes('Низкий')) {
        return 3; // Низкий
    }
    return 2; // По умолчанию средний
}

// Парсинг даты из строки "15.06.2026 14:30" или "15.06.2026"
function parseDateFromString(dateString) {
    if (!dateString || dateString === 'Без срока') {
        return Infinity; // Задачи без срока отправляем в конец
    }
    
    // Поддерживаем форматы: "15.06.2026 14:30" и "15.06.2026"
    let parts = dateString.split(' ');
    let dateParts = parts[0].split('.');
    
    let year = parseInt(dateParts[2]);
    let month = parseInt(dateParts[1]) - 1;
    let day = parseInt(dateParts[0]);
    let hour = 0, minute = 0;
    
    if (parts[1]) {
        let timeParts = parts[1].split(':');
        hour = parseInt(timeParts[0]);
        minute = parseInt(timeParts[1]);
    }
    
    return new Date(year, month, day, hour, minute).getTime();
}

// Обработчик изменения сортировки для командных задач
function handleTeamSortChange() {
    const sortBy = document.getElementById('teamSortBy').value;
    const sortOrder = document.getElementById('teamSortOrder').value;
    
    if (!sortBy) return;
    
    // Сортируем каждую колонку отдельно
    sortTasks('pending-tasks', sortBy, sortOrder);
    sortTasks('inprogress-tasks', sortBy, sortOrder);
    sortTasks('completed-tasks', sortBy, sortOrder);
}

// Обработчик изменения сортировки для личных задач
function handlePersonalSortChange() {
    const sortBy = document.getElementById('personalSortBy').value;
    const sortOrder = document.getElementById('personalSortOrder').value;
    
    if (!sortBy) return;
    
    sortTasks('personal-pending-tasks', sortBy, sortOrder);
    sortTasks('personal-inprogress-tasks', sortBy, sortOrder);
    sortTasks('personal-completed-tasks', sortBy, sortOrder);
}
// ========== УПРАВЛЕНИЕ КОМАНДОЙ ==========

function openTeamSettingsModal(teamId, teamName) {
    console.log('openTeamSettingsModal called', teamId, teamName);
    document.getElementById('teamSettingsName').innerText = teamName;
    openModal('teamSettingsModal');
    
    // Загружаем список участников
    fetch('dashboard.php?get_team_members=1&team_id=' + teamId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderTeamSettings(teamId, data.members, data.user_role);
            } else {
                document.getElementById('teamSettingsContent').innerHTML = '<p style="color: red;">Ошибка загрузки участников</p>';
            }
        })
        .catch(error => {
            console.error('Ошибка:', error);
            document.getElementById('teamSettingsContent').innerHTML = '<p style="color: red;">Ошибка загрузки</p>';
        });
}

function renderTeamSettings(teamId, members, userRole) {
    const isOwner = userRole === 'owner';
    
    let membersHtml = '<div class="team-members-list">';
    members.forEach(member => {
        const isCurrentOwner = member.role === 'owner';
        const canManage = isOwner && !isCurrentOwner;
        
        membersHtml += `
            <div class="member-item">
                <div class="member-info">
                    <span class="member-name">${escapeHtml(member.full_name)}</span>
                    <span class="member-email">${escapeHtml(member.email)}</span>
                    <span class="member-role">${member.role === 'owner' ? '👑 Руководитель' : '👤 Участник'}</span>
                </div>
                <div class="member-actions">
                    ${canManage ? `
                        <select onchange="changeMemberRole(${teamId}, ${member.user_id}, this.value)" class="sort-select">
                            <option value="member" ${member.role === 'member' ? 'selected' : ''}>Участник</option>
                            <option value="owner" ${member.role === 'owner' ? 'selected' : ''}>Руководитель</option>
                        </select>
                        <button class="btn-icon btn-danger-icon" onclick="removeMember(${teamId}, ${member.user_id})" title="Удалить">🗑</button>
                    ` : ''}
                </div>
            </div>
        `;
    });
    membersHtml += '</div>';
    
    let inviteHtml = '';
    if (isOwner) {
        inviteHtml = `
            <form method="POST" action="" class="invite-form" onsubmit="return inviteToTeam(event, ${teamId})">
                <input type="email" id="invite_email" placeholder="Email пользователя" required>
                <button type="submit" class="btn-small">➕ Пригласить</button>
            </form>
        `;
    }
    
    let deleteHtml = '';
    if (isOwner) {
        deleteHtml = `
            <button class="btn btn-block delete-team-btn" onclick="deleteTeam(${teamId})">🗑 Удалить команду</button>
        `;
    }
    
    document.getElementById('teamSettingsContent').innerHTML = `
        <h4>👥 Участники команды</h4>
        ${inviteHtml}
        ${membersHtml}
        ${deleteHtml}
    `;
}

function inviteToTeam(event, teamId) {
    event.preventDefault();
    const email = document.getElementById('invite_email').value;
    
    if (!email) {
        alert('Введите email');
        return false;
    }
    
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'dashboard.php';
    form.innerHTML = `
        <input type="hidden" name="invite_to_team" value="1">
        <input type="hidden" name="team_id" value="${teamId}">
        <input type="hidden" name="invite_email" value="${email}">
    `;
    document.body.appendChild(form);
    form.submit();
}

function changeMemberRole(teamId, memberId, newRole) {
    if (confirm('Изменить роль участника?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'dashboard.php';
        form.innerHTML = `
            <input type="hidden" name="change_role" value="1">
            <input type="hidden" name="team_id" value="${teamId}">
            <input type="hidden" name="member_id" value="${memberId}">
            <input type="hidden" name="new_role" value="${newRole}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function removeMember(teamId, memberId) {
    if (confirm('Удалить участника из команды?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'dashboard.php';
        form.innerHTML = `
            <input type="hidden" name="remove_member" value="1">
            <input type="hidden" name="team_id" value="${teamId}">
            <input type="hidden" name="member_id" value="${memberId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function deleteTeam(teamId) {
    if (confirm('Вы уверены, что хотите удалить команду? Это действие необратимо!')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'dashboard.php';
        form.innerHTML = `
            <input type="hidden" name="delete_team" value="1">
            <input type="hidden" name="team_id" value="${teamId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}