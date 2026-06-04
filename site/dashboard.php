<?php
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

$teams = getUserTeams($user_id);
$selected_team_id = isset($_GET['team_id']) ? $_GET['team_id'] : (isset($teams[0]) ? $teams[0]['id'] : null);
$personal_tasks = getPersonalTasks($user_id);

$personal_tasks_by_status = [
    'pending' => [],
    'in_progress' => [],
    'completed' => []
];

foreach ($personal_tasks as $task) {
    $status = $task['status'];
    if (isset($personal_tasks_by_status[$status])) {
        $personal_tasks_by_status[$status][] = $task;
    }
}

$current_team = null;
$team_tasks = [];
$user_role = 'member';

if ($selected_team_id) {
    foreach ($teams as $t) {
        if ($t['id'] == $selected_team_id) {
            $current_team = $t;
            $user_role = $t['user_role'] ?? 'member';
            break;
        }
    }
    $team_tasks = getTeamTasks($selected_team_id);
}

$team_tasks_by_status = [
    'pending' => [],
    'in_progress' => [],
    'completed' => []
];

foreach ($team_tasks as $task) {
    $status = $task['status'];
    if (isset($team_tasks_by_status[$status])) {
        $team_tasks_by_status[$status][] = $task;
    }
}
// ============ УПРАВЛЕНИЕ КОМАНДОЙ ============

// Получение списка участников команды
if (isset($_GET['get_team_members']) && isset($_GET['team_id'])) {
    header('Content-Type: application/json');
    $team_id = $_GET['team_id'];
    $db = new Database();
    $members = $db->getTeamMembers($team_id);
    $current_user_role = $db->getUserRoleInTeam($team_id, $user_id);
    echo json_encode(['success' => true, 'members' => $members, 'user_role' => $current_user_role]);
    exit();
}

// Приглашение пользователя в команду
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['invite_to_team'])) {
    $team_id = $_POST['team_id'];
    $email = trim($_POST['invite_email']);
    
    if (!empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $db = new Database();
        $result = $db->inviteToTeam($team_id, $email, $user_id);
        if ($result['success']) {
            $success = "Пользователь приглашен в команду";
        } else {
            $error = $result['error'] ?? "Ошибка приглашения";
        }
    } else {
        $error = "Введите корректный email";
    }
    header("Location: dashboard.php?team_id=" . $team_id . "&tab=teams");
    exit();
}

// Изменение роли участника
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_role'])) {
    $team_id = $_POST['team_id'];
    $member_id = $_POST['member_id'];
    $new_role = $_POST['new_role'];
    
    $db = new Database();
    $result = $db->changeMemberRole($team_id, $member_id, $new_role, $user_id);
    if ($result['success']) {
        $success = "Роль изменена";
    } else {
        $error = $result['error'] ?? "Ошибка изменения роли";
    }
    header("Location: dashboard.php?team_id=" . $team_id . "&tab=teams");
    exit();
}

// Удаление участника из команды
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['remove_member'])) {
    $team_id = $_POST['team_id'];
    $member_id = $_POST['member_id'];
    
    $db = new Database();
    $result = $db->removeMemberFromTeam($team_id, $member_id, $user_id);
    if ($result['success']) {
        $success = "Участник удален из команды";
    } else {
        $error = $result['error'] ?? "Ошибка удаления участника";
    }
    header("Location: dashboard.php?team_id=" . $team_id . "&tab=teams");
    exit();
}

// Удаление команды
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_team'])) {
    $team_id = $_POST['team_id'];
    
    $db = new Database();
    $result = $db->deleteTeam($team_id, $user_id);
    if ($result['success']) {
        $success = "Команда удалена";
        header("Location: dashboard.php?tab=teams");
        exit();
    } else {
        $error = $result['error'] ?? "Ошибка удаления команды";
    }
}

// Обработка обновления статуса
if (isset($_GET['update_task_status']) && isset($_GET['task_id']) && isset($_GET['new_status'])) {
    $task_id = $_GET['task_id'];
    $new_status = $_GET['new_status'];
    updateTaskStatus($task_id, $new_status);
    header("Location: dashboard.php?team_id=" . $selected_team_id . "&tab=teams");
    exit();
}

if (isset($_GET['update_personal_status']) && isset($_GET['task_id']) && isset($_GET['new_status'])) {
    $task_id = $_GET['task_id'];
    $new_status = $_GET['new_status'];
    updatePersonalTaskStatus($task_id, $new_status);
    header("Location: dashboard.php?tab=personal");
    exit();
}

// AJAX получение данных задачи для редактирования
if (isset($_GET['get_task_data']) && isset($_GET['task_id']) && isset($_GET['type'])) {
    header('Content-Type: application/json');
    
    $task_id = $_GET['task_id'];
    $type = $_GET['type'];
    $db = new Database();
    
    if ($type == 'personal') {
        $task = $db->getTaskById($task_id, 'personal_tasks');
    } else {
        $task = $db->getTaskById($task_id, 'tasks');
    }
    
    if ($task) {
        echo json_encode(['success' => true, 'task' => $task]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Задача не найдена']);
    }
    exit();
}

// AJAX обновление статуса задачи команды (без перезагрузки)
if (isset($_GET['ajax_update_task_status']) && isset($_GET['task_id']) && isset($_GET['new_status'])) {
    header('Content-Type: application/json');
    $task_id = $_GET['task_id'];
    $new_status = $_GET['new_status'];
    
    $db = new Database();
    $result = $db->updateTaskStatus($task_id, $new_status);
    
    if (!isset($result['error'])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit();
}

// AJAX обновление статуса личной задачи (без перезагрузки)
if (isset($_GET['ajax_update_personal_status']) && isset($_GET['task_id']) && isset($_GET['new_status'])) {
    header('Content-Type: application/json');
    $task_id = $_GET['task_id'];
    $new_status = $_GET['new_status'];
    
    $db = new Database();
    $result = $db->updatePersonalTaskStatus($task_id, $new_status);
    
    if (!isset($result['error'])) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
    exit();
}

// Обработка редактирования задачи команды
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_task'])) {
    $task_id = $_POST['task_id'];
    $title = trim($_POST['task_title']);
    $description = trim($_POST['task_description']);
    $priority = $_POST['task_priority'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    
    if (!empty($title)) {
        $db = new Database();
        $result = $db->updateTask($task_id, [
            'title' => $title,
            'description' => $description,
            'priority' => (int)$priority,
            'due_date' => $due_date
        ]);
        
        if (!isset($result['error'])) {
            header("Location: dashboard.php?team_id=" . $selected_team_id . "&tab=teams");
            exit();
        }
    }
}

// Обработка редактирования личной задачи
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_personal_task'])) {
    $task_id = $_POST['task_id'];
    $title = trim($_POST['task_title']);
    $description = trim($_POST['task_description']);
    $priority = $_POST['task_priority'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    
    if (!empty($title)) {
        $db = new Database();
        $result = $db->updatePersonalTask($task_id, [
            'title' => $title,
            'description' => $description,
            'priority' => (int)$priority,
            'due_date' => $due_date
        ]);
        
        if (!isset($result['error'])) {
            header("Location: dashboard.php?tab=personal");
            exit();
        }
    }
}

// Обработка добавления команды
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_team'])) {
    $name = trim($_POST['team_name']);
    $description = trim($_POST['team_description']);
    
    if (!empty($name)) {
        $db = new Database();
        $team_id = $db->createTeam($name, $description, $user_id);
        
        if ($team_id) {
            header("Location: dashboard.php?team_id=" . $team_id);
            exit();
        } else {
            $error = "Ошибка создания команды";
        }
    }
}

// Обработка добавления задачи в команду
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_task']) && $selected_team_id) {
    $title = trim($_POST['task_title']);
    $description = trim($_POST['task_description']);
    $priority = $_POST['task_priority'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    
    // Преобразуем формат даты из datetime-local в формат базы данных
    if ($due_date) {
        $due_date = str_replace('T', ' ', $due_date) . ':00';
        
        // Валидация даты (нельзя указывать прошлую дату и время)
        $due_timestamp = strtotime($due_date);
        $current_timestamp = time();
        if ($due_timestamp < $current_timestamp) {
            $error = 'Срок выполнения не может быть в прошлом';
        }
    }
    
    if (empty($error) && !empty($title)) {
        $db = new Database();
        $result = $db->createTask([
            'title' => $title,
            'description' => $description,
            'priority' => (int)$priority,
            'status' => 'pending',
            'team_id' => $selected_team_id,
            'user_id' => $user_id,
            'due_date' => $due_date
        ]);
        
        if (!isset($result['error'])) {
            header("Location: dashboard.php?team_id=" . $selected_team_id);
            exit();
        }
    }
}

// Обработка добавления личной задачи
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_personal_task'])) {
    $title = trim($_POST['personal_task_title']);
    $description = trim($_POST['personal_task_description']);
    $priority = $_POST['personal_task_priority'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
    
    // Преобразуем формат даты из datetime-local в формат базы данных
    if ($due_date) {
        $due_date = str_replace('T', ' ', $due_date) . ':00';
        
        $due_timestamp = strtotime($due_date);
        $current_timestamp = time();
        if ($due_timestamp < $current_timestamp) {
            $error = 'Срок выполнения не может быть в прошлом';
        }
    }
    
    if (empty($error) && !empty($title)) {
        $db = new Database();
        $result = $db->createPersonalTask([
            'user_id' => $user_id,
            'title' => $title,
            'description' => $description,
            'priority' => (int)$priority,
            'status' => 'pending',
            'due_date' => $due_date
        ]);
        
        if (!isset($result['error'])) {
            header("Location: dashboard.php?tab=personal");
            exit();
        } else {
            $error = "Ошибка создания задачи: " . ($result['message'] ?? 'Неизвестная ошибка');
        }
    }
}

// Обработка удаления задачи команды
if (isset($_GET['delete_task'])) {
    $task_id = $_GET['delete_task'];
    $db = new Database();
    $db->deleteTask($task_id);
    header("Location: dashboard.php?team_id=" . $selected_team_id . "&tab=teams");
    exit();
}

// Обработка удаления личной задачи
if (isset($_GET['delete_personal_task'])) {
    $task_id = $_GET['delete_personal_task'];
    $db = new Database();
    $db->deletePersonalTask($task_id);
    header("Location: dashboard.php?tab=personal");
    exit();
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'teams';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZTask - Панель управления</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="dashboard">
        <header class="dashboard-header">
            <div class="container">
                <div class="logo">
    <h1>⚡ ZTask</h1>
</div>
                <div class="user-info">
                    <button class="theme-toggle" onclick="toggleTheme()" id="themeToggle">🌙 Темная</button>
                    <span>👋 Добро пожаловать, <?php echo htmlspecialchars($_SESSION['full_name'] ?: $_SESSION['username']); ?>!</span>
                    <a href="logout.php" class="btn-logout">🚪 Выйти</a>
                </div>
            </div>
        </header>
        
        <main class="dashboard-content">
            <div class="container">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <!-- Вкладка Команды -->
                <div id="teams-tab" class="tab-content <?php echo $active_tab == 'teams' ? 'active' : ''; ?>">
                    <section class="projects-section">
                        <div class="section-header">
                            <h2>👥 Мои команды</h2>
                            <button class="btn-add" onclick="openModal('teamModal')">+ Новая команда</button>
                        </div>
                        
                        <div class="projects-grid">
                            <?php if (empty($teams)): ?>
                                <p style="color: #666; grid-column: 1/-1; text-align: center; padding: 40px;">
                                    У вас пока нет команд. Создайте первую команду!
                                </p>
                            <?php else: ?>
                                <?php foreach ($teams as $team): ?>
                                    <div class="project-card <?php echo ($selected_team_id == $team['id']) ? 'selected' : ''; ?>" 
    onclick="selectTeam('<?php echo $team['id']; ?>')">
    <button class="team-settings-btn" type="button" onclick="event.preventDefault(); event.stopPropagation(); openTeamSettingsModal(<?php echo $team['id']; ?>, '<?php echo htmlspecialchars($team['name']); ?>')">
    ⚙️
</button>
    <h3>👥 <?php echo htmlspecialchars($team['name']); ?></h3>
    <p class="project-description">
        <?php echo htmlspecialchars($team['description'] ?: 'Нет описания'); ?>
    </p>
    <div class="project-meta">
        <span>👑 <?php echo ($team['user_role'] == 'owner') ? 'Руководитель' : 'Участник'; ?></span>
        <span>📅 Создана: <?php echo date('d.m.Y', strtotime($team['created_at'])); ?></span>
    </div>
</div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>
                    
                    <?php if ($current_team): ?>
                    <section class="project-tasks-board" data-team-id="<?php echo $selected_team_id; ?>">
                        <div class="section-header">
                            <h2>📊 Задачи команды: <?php echo htmlspecialchars($current_team['name']); ?></h2>
                            <button class="btn-add" onclick="openModal('taskModal')">+ Новая задача</button>
                            <?php if ($user_role == 'owner'): ?>
                                <span class="badge" style="background: #dc3545; color: white; padding: 5px 10px; border-radius: 20px;">👑 Вы руководитель</span>
                            <?php else: ?>
                                <span class="badge" style="background: #198754; color: white; padding: 5px 10px; border-radius: 20px;">👤 Участник</span>
                            <?php endif; ?>
                        </div>
                        <div class="sort-container">
    <div class="sort-label">
        📊 Сортировать по:
        <select id="teamSortBy" class="sort-select" onchange="handleTeamSortChange()">
            <option value="">-- Выберите --</option>
            <option value="priority">Приоритету</option>
            <option value="due_date">Сроку выполнения</option>
        </select>
    </div>
    <div class="sort-label">
        Порядок:
        <select id="teamSortOrder" class="sort-select" onchange="handleTeamSortChange()">
            <option value="asc">По возрастанию</option>
            <option value="desc">По убыванию</option>
        </select>
    </div>
</div>
                        <div class="board-columns">
                            <!-- Колонка Нужно сделать -->
                            <div class="column" data-status="pending">
                                <div class="column-header">
                                    <h3>📝 Нужно сделать</h3>
                                    <span class="task-count"><?php echo count($team_tasks_by_status['pending']); ?></span>
                                </div>
                                <div class="task-list" id="pending-tasks" data-status="pending">
                                    <?php foreach ($team_tasks_by_status['pending'] as $task): ?>
                                        <div class="task-card" draggable="true" data-task-id="<?php echo $task['id']; ?>">
                                            <div class="task-header">
                                                <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                    else echo 'medium';
                                                ?>">
                                                    <?php 
                                                        $priority_val = $task['priority'];
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        else: echo '🟡 Средний';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
    <span>📅 <?php echo $task['due_date'] ? date('d.m.Y H:i', strtotime($task['due_date'])) : 'Без срока'; ?></span>
</div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="openEditTaskModal(<?php echo $task['id']; ?>, 'team')">✏ Редактировать</button>
                                                <button class="btn-small" onclick="updateTaskStatusAjax(<?php echo $task['id']; ?>, 'in_progress', '<?php echo $selected_team_id; ?>', this.parentElement.parentElement)">▶ В работу</button>
                                                <button class="btn-small btn-danger" onclick="deleteTask(<?php echo $task['id']; ?>, '<?php echo $selected_team_id; ?>')">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <!-- Колонка В процессе -->
                            <div class="column" data-status="in_progress">
                                <div class="column-header">
                                    <h3>⚡ В процессе</h3>
                                    <span class="task-count"><?php echo count($team_tasks_by_status['in_progress']); ?></span>
                                </div>
                                <div class="task-list" id="inprogress-tasks" data-status="in_progress">
                                    <?php foreach ($team_tasks_by_status['in_progress'] as $task): ?>
                                        <div class="task-card" draggable="true" data-task-id="<?php echo $task['id']; ?>">
                                            <div class="task-header">
                                                <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                    else echo 'medium';
                                                ?>">
                                                    <?php 
                                                        $priority_val = $task['priority'];
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        else: echo '🟡 Средний';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
    <span>📅 <?php echo $task['due_date'] ? date('d.m.Y H:i', strtotime($task['due_date'])) : 'Без срока'; ?></span>
</div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="openEditTaskModal(<?php echo $task['id']; ?>, 'team')">✏ Редактировать</button>
                                                <button class="btn-small" onclick="updateTaskStatusAjax(<?php echo $task['id']; ?>, 'completed', '<?php echo $selected_team_id; ?>', this.parentElement.parentElement)">✅ Завершить</button>
                                                <button class="btn-small" onclick="updateTaskStatusAjax(<?php echo $task['id']; ?>, 'pending', '<?php echo $selected_team_id; ?>', this.parentElement.parentElement)">◀ Назад</button>
                                                <button class="btn-small btn-danger" onclick="deleteTask(<?php echo $task['id']; ?>, '<?php echo $selected_team_id; ?>')">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <!-- Колонка Завершено -->
                            <div class="column" data-status="completed">
                                <div class="column-header">
                                    <h3>✅ Завершено</h3>
                                    <span class="task-count"><?php echo count($team_tasks_by_status['completed']); ?></span>
                                </div>
                                <div class="task-list" id="completed-tasks" data-status="completed">
                                    <?php foreach ($team_tasks_by_status['completed'] as $task): ?>
                                        <div class="task-card" draggable="true" data-task-id="<?php echo $task['id']; ?>" style="opacity: 0.7;">
                                            <div class="task-header">
                                                <span class="task-title">✅ <?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                    else echo 'medium';
                                                ?>">
                                                    <?php 
                                                        $priority_val = $task['priority'];
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        else: echo '🟡 Средний';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'], 0, 80)) . (strlen($task['description']) > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
    <span>📅 <?php echo $task['due_date'] ? date('d.m.Y H:i', strtotime($task['due_date'])) : 'Без срока'; ?></span>
</div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="openEditTaskModal(<?php echo $task['id']; ?>, 'team')">✏ Редактировать</button>
                                                <button class="btn-small" onclick="updateTaskStatusAjax(<?php echo $task['id']; ?>, 'in_progress', '<?php echo $selected_team_id; ?>', this.parentElement.parentElement)">🔄 Вернуть</button>
                                                <button class="btn-small btn-danger" onclick="deleteTask(<?php echo $task['id']; ?>, '<?php echo $selected_team_id; ?>')">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </section>
                    <?php endif; ?>
                </div>
                
                <!-- Вкладка Личные задачи -->
                <div id="personal-tab" class="tab-content <?php echo $active_tab == 'personal' ? 'active' : ''; ?>">
                    <section class="personal-tasks-list">
                        <div class="section-header">
                            <h2>👤 Личные задачи</h2>
                            <button class="btn-add" onclick="openModal('personalTaskModal')">+ Новая личная задача</button>
                        </div>
                        <div class="sort-container">
    <div class="sort-label">
        📊 Сортировать по:
        <select id="personalSortBy" class="sort-select" onchange="handlePersonalSortChange()">
            <option value="">-- Выберите --</option>
            <option value="priority">Приоритету</option>
            <option value="due_date">Сроку выполнения</option>
        </select>
    </div>
    <div class="sort-label">
        Порядок:
        <select id="personalSortOrder" class="sort-select" onchange="handlePersonalSortChange()">
            <option value="asc">По возрастанию</option>
            <option value="desc">По убыванию</option>
        </select>
    </div>
</div>
                        <div class="board-columns">
                            <div class="column" data-status="pending">
                                <div class="column-header">
                                    <h3>📝 Нужно сделать</h3>
                                    <span class="task-count"><?php echo count($personal_tasks_by_status['pending']); ?></span>
                                </div>
                                <div class="task-list" id="personal-pending-tasks" data-status="pending">
                                    <?php foreach ($personal_tasks_by_status['pending'] as $task): ?>
                                        <div class="task-card" draggable="true" data-task-id="<?php echo $task['id']; ?>">
                                            <div class="task-header">
                                                <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                ?>">
                                                    <?php 
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'] ?? '', 0, 80)) . (strlen($task['description'] ?? '') > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
    <span>📅 <?php echo $task['due_date'] ? date('d.m.Y H:i', strtotime($task['due_date'])) : 'Без срока'; ?></span>
</div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="openEditTaskModal(<?php echo $task['id']; ?>, 'personal')">✏ Редактировать</button>
                                                <button class="btn-small" onclick="updatePersonalTaskStatusAjax(<?php echo $task['id']; ?>, 'in_progress', this.parentElement.parentElement)">▶ В работу</button>
                                                <button class="btn-small btn-danger" onclick="deletePersonalTask(<?php echo $task['id']; ?>)">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="column" data-status="in_progress">
                                <div class="column-header">
                                    <h3>⚡ В процессе</h3>
                                    <span class="task-count"><?php echo count($personal_tasks_by_status['in_progress']); ?></span>
                                </div>
                                <div class="task-list" id="personal-inprogress-tasks" data-status="in_progress">
                                    <?php foreach ($personal_tasks_by_status['in_progress'] as $task): ?>
                                        <div class="task-card" draggable="true" data-task-id="<?php echo $task['id']; ?>">
                                            <div class="task-header">
                                                <span class="task-title"><?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                ?>">
                                                    <?php 
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'] ?? '', 0, 80)) . (strlen($task['description'] ?? '') > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
                                                <span>📅 <?php echo $task['due_date'] ? date('d.m.Y', strtotime($task['due_date'])) : 'Без срока'; ?></span>
                                            </div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="openEditTaskModal(<?php echo $task['id']; ?>, 'personal')">✏ Редактировать</button>
                                                <button class="btn-small" onclick="updatePersonalTaskStatusAjax(<?php echo $task['id']; ?>, 'completed', this.parentElement.parentElement)">✅ Завершить</button>
                                                <button class="btn-small" onclick="updatePersonalTaskStatusAjax(<?php echo $task['id']; ?>, 'pending', this.parentElement.parentElement)">◀ Назад</button>
                                                <button class="btn-small btn-danger" onclick="deletePersonalTask(<?php echo $task['id']; ?>)">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            
                            <div class="column" data-status="completed">
                                <div class="column-header">
                                    <h3>✅ Завершено</h3>
                                    <span class="task-count"><?php echo count($personal_tasks_by_status['completed']); ?></span>
                                </div>
                                <div class="task-list" id="personal-completed-tasks" data-status="completed">
                                    <?php foreach ($personal_tasks_by_status['completed'] as $task): ?>
                                        <div class="task-card" draggable="true" data-task-id="<?php echo $task['id']; ?>" style="opacity: 0.7;">
                                            <div class="task-header">
                                                <span class="task-title">✅ <?php echo htmlspecialchars($task['title']); ?></span>
                                                <span class="task-priority priority-<?php 
                                                    $priority_val = $task['priority'];
                                                    if ($priority_val == 1) echo 'high';
                                                    elseif ($priority_val == 2) echo 'medium';
                                                    elseif ($priority_val == 3) echo 'low';
                                                ?>">
                                                    <?php 
                                                        if ($priority_val == 1): echo '🔴 Высокий';
                                                        elseif ($priority_val == 2): echo '🟡 Средний';
                                                        elseif ($priority_val == 3): echo '🟢 Низкий';
                                                        endif;
                                                    ?>
                                                </span>
                                            </div>
                                            <p class="task-description">
                                                <?php echo htmlspecialchars(substr($task['description'] ?? '', 0, 80)) . (strlen($task['description'] ?? '') > 80 ? '...' : ''); ?>
                                            </p>
                                            <div class="task-footer">
                                                <span>📅 <?php echo $task['due_date'] ? date('d.m.Y', strtotime($task['due_date'])) : 'Без срока'; ?></span>
                                            </div>
                                            <div class="task-actions">
                                                <button class="btn-small" onclick="openEditTaskModal(<?php echo $task['id']; ?>, 'personal')">✏ Редактировать</button>
                                                <button class="btn-small btn-danger" onclick="deletePersonalTask(<?php echo $task['id']; ?>)">🗑 Удалить</button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
                
                <!-- Заглушки для других вкладок -->
                <div id="gantt-tab" class="tab-content <?php echo $active_tab == 'gantt' ? 'active' : ''; ?>">
                    <div class="gantt-placeholder">
                        <h3>📊 Диаграмма Ганта</h3>
                        <p>Функция находится в разработке.</p>
                    </div>
                </div>
                
                <div id="analytics-tab" class="tab-content <?php echo $active_tab == 'analytics' ? 'active' : ''; ?>">
                    <div class="gantt-placeholder">
                        <h3>📈 Аналитика и отчеты</h3>
                        <p>Функция находится в разработке.</p>
                    </div>
                </div>
                
                <div id="calendar-tab" class="tab-content <?php echo $active_tab == 'calendar' ? 'active' : ''; ?>">
                    <div class="gantt-placeholder">
                        <h3>📅 Календарь задач</h3>
                        <p>Функция находится в разработке.</p>
                    </div>
                </div>
                
                <div id="settings-tab" class="tab-content <?php echo $active_tab == 'settings' ? 'active' : ''; ?>">
                    <div class="gantt-placeholder">
                        <h3>⚙️ Настройки профиля</h3>
                        <p>Функция находится в разработке.</p>
                    </div>
                </div>
                
            </div>
        </main>
        
        <footer class="dashboard-footer">
            <div class="container">
                <div class="tabs">
                    <button class="tab-link <?php echo $active_tab == 'teams' ? 'active' : ''; ?>" onclick="switchTab('teams')">👥 Мои команды</button>
                    <button class="tab-link <?php echo $active_tab == 'personal' ? 'active' : ''; ?>" onclick="switchTab('personal')">👤 Личные задачи</button>
                    <button class="tab-link <?php echo $active_tab == 'gantt' ? 'active' : ''; ?>" onclick="switchTab('gantt')">📊 Диаграмма Ганта</button>
                    <button class="tab-link <?php echo $active_tab == 'analytics' ? 'active' : ''; ?>" onclick="switchTab('analytics')">📈 Аналитика</button>
                    <button class="tab-link <?php echo $active_tab == 'calendar' ? 'active' : ''; ?>" onclick="switchTab('calendar')">📅 Календарь</button>
                    <button class="tab-link <?php echo $active_tab == 'settings' ? 'active' : ''; ?>" onclick="switchTab('settings')">⚙️ Настройки</button>
                </div>
            </div>
        </footer>
    </div>
    
    <!-- Модальное окно для создания команды -->
    <div id="teamModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ Создать новую команду</h3>
                <button class="close-modal" onclick="closeModal('teamModal')">&times;</button>
            </div>
            <form method="POST" action="" id="teamForm" onsubmit="return validateTeamForm()">
                <div class="form-group">
                    <label for="team_name">Название команды *</label>
                    <input type="text" id="team_name" name="team_name" required>
                </div>
                <div class="form-group">
                    <label for="team_description">Описание</label>
                    <textarea id="team_description" name="team_description" rows="4"></textarea>
                </div>
                <button type="submit" name="add_team" class="btn btn-block">Создать команду</button>
            </form>
        </div>
    </div>
    
   <!-- Модальное окно для создания задачи команды -->
<div id="taskModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>➕ Создать новую задачу</h3>
            <button class="close-modal" onclick="closeModal('taskModal')">&times;</button>
        </div>
        <form method="POST" action="" id="taskForm" onsubmit="return validateTaskFormWithDate()">
            <div class="form-group">
                <label for="task_title">Название задачи *</label>
                <input type="text" id="task_title" name="task_title" required>
            </div>
            <div class="form-group">
                <label for="task_description">Описание</label>
                <textarea id="task_description" name="task_description" rows="4"></textarea>
            </div>
            <div class="form-group">
                <label for="task_priority">Приоритет</label>
                <select id="task_priority" name="task_priority">
                    <option value="1">🔴 Высокий</option>
                    <option value="2" selected>🟡 Средний</option>
                    <option value="3">🟢 Низкий</option>
                </select>
            </div>
            <div class="form-group">
                <label for="due_date">Срок выполнения (дата и время)</label>
                <input type="datetime-local" id="due_date" name="due_date" step="60">
                <small style="color: var(--text-muted); display: block; margin-top: 5px;">Формат: ДД.ММ.ГГГГ ЧЧ:ММ</small>
            </div>
            <button type="submit" name="add_task" class="btn btn-block">Создать задачу</button>
        </form>
    </div>
</div>
    
    <!-- Модальное окно для создания личной задачи -->
<div id="personalTaskModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>➕ Новая личная задача</h3>
            <button class="close-modal" onclick="closeModal('personalTaskModal')">&times;</button>
        </div>
        <form method="POST" action="" id="personalTaskForm" onsubmit="return validatePersonalTaskFormWithDate()">
            <div class="form-group">
                <label for="personal_task_title">Название *</label>
                <input type="text" id="personal_task_title" name="personal_task_title" required>
            </div>
            <div class="form-group">
                <label for="personal_task_description">Описание</label>
                <textarea id="personal_task_description" name="personal_task_description" rows="4"></textarea>
            </div>
            <div class="form-group">
                <label for="personal_task_priority">Приоритет</label>
                <select id="personal_task_priority" name="personal_task_priority">
                    <option value="1">🔴 Высокий</option>
                    <option value="2" selected>🟡 Средний</option>
                    <option value="3">🟢 Низкий</option>
                </select>
            </div>
            <div class="form-group">
                <label for="due_date">Срок выполнения (дата и время)</label>
                <input type="datetime-local" id="due_date" name="due_date" step="60">
                <small style="color: var(--text-muted); display: block; margin-top: 5px;">Формат: ДД.ММ.ГГГГ ЧЧ:ММ</small>
            </div>
            <button type="submit" name="add_personal_task" class="btn btn-block">Создать задачу</button>
        </form>
    </div>
</div>
    
   <!-- Модальное окно для редактирования задачи -->
<div id="editTaskModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>✏ Редактировать задачу</h3>
            <button class="close-modal" onclick="closeModal('editTaskModal')">&times;</button>
        </div>
        <form method="POST" action="" id="editTaskForm" onsubmit="return validateEditTaskFormWithDate()">
            <input type="hidden" name="task_id" id="edit_task_id">
            
            <div class="form-group">
                <label for="edit_task_title">Название задачи *</label>
                <input type="text" id="edit_task_title" name="task_title" required>
            </div>
            
            <div class="form-group">
                <label for="edit_task_description">Описание</label>
                <textarea id="edit_task_description" name="task_description" rows="4"></textarea>
            </div>
            
            <div class="form-group">
                <label for="edit_task_priority">Приоритет</label>
                <select id="edit_task_priority" name="task_priority">
                    <option value="1">🔴 Высокий</option>
                    <option value="2" selected>🟡 Средний</option>
                    <option value="3">🟢 Низкий</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="edit_task_due_date">Срок выполнения (дата и время)</label>
                <input type="datetime-local" id="edit_task_due_date" name="due_date" step="60">
                <small style="color: var(--text-muted); display: block; margin-top: 5px;">Формат: ДД.ММ.ГГГГ ЧЧ:ММ</small>
            </div>
            
            <button type="submit" class="btn btn-block">💾 Сохранить изменения</button>
        </form>
    </div>
</div>
    <!-- Модальное окно для редактирования задачи -->
    <div id="editTaskModal" class="modal">
        ...
    </div>

    <!-- Модальное окно управления командой -->
    <div id="teamSettingsModal" class="modal">
        <div class="modal-content" style="max-width: 600px;">
            <div class="modal-header">
                <h3>⚙️ Управление командой: <span id="teamSettingsName"></span></h3>
                <button class="close-modal" onclick="closeModal('teamSettingsModal')">&times;</button>
            </div>
            <div id="teamSettingsContent">
                <div style="text-align: center; padding: 20px;">Загрузка...</div>
            </div>
        </div>
    </div>

    <script src="js/script.js"></script>
</body>
</html>