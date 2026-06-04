<?php
session_start();

// Загрузка переменных окружения
$env_file = __DIR__ . '/../.env';
if (file_exists($env_file)) {
    $lines = file($env_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
            list($key, $value) = explode('=', $line, 2);
            $_ENV[trim($key)] = trim($value);
        }
    }
}

define('SUPABASE_URL', $_ENV['SUPABASE_URL'] ?? '');
define('SUPABASE_KEY', $_ENV['SUPABASE_KEY'] ?? '');

class Database {
    private $url;
    private $key;
    
    public function __construct() {
        $this->url = SUPABASE_URL;
        $this->key = SUPABASE_KEY;
    }
    
    private function request($method, $table, $data = null, $params = []) {
        $url = $this->url . '/rest/v1/' . $table;
        
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }
        
        $ch = curl_init($url);
        
        $headers = [
            'apikey: ' . $this->key,
            'Authorization: Bearer ' . $this->key,
            'Content-Type: application/json'
        ];
        
        if ($method == 'POST') {
            $headers[] = 'Prefer: return=representation';
        }
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        if ($method == 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method == 'PATCH') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PATCH');
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        } elseif ($method == 'DELETE') {
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'DELETE');
        }
        
        $response = curl_exec($ch);
        
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            error_log("CURL Error: " . $error);
            return ['error' => true, 'message' => 'CURL Error: ' . $error];
        }
        
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($method == 'DELETE') {
            if ($httpCode == 200 || $httpCode == 204) {
                return ['success' => true];
            }
            error_log("DELETE HTTP Error: $httpCode, Response: $response");
            return ['error' => true, 'message' => 'HTTP Error: ' . $httpCode];
        }
        
        if ($httpCode >= 400) {
            error_log("HTTP Error $httpCode: $response");
            $errorResponse = json_decode($response, true);
            if ($errorResponse && isset($errorResponse['message'])) {
                return ['error' => true, 'message' => $errorResponse['message']];
            }
            return ['error' => true, 'message' => 'HTTP Error: ' . $httpCode];
        }
        
        if (empty($response)) {
            return [];
        }
        
        return json_decode($response, true);
    }
    
    // ============ ПОЛЬЗОВАТЕЛИ ============
    
    public function findUserByEmail($email) {
        $params = ['email' => 'eq.' . $email];
        $result = $this->request('GET', 'profiles', null, $params);
        
        if ($result && !isset($result['error']) && !empty($result)) {
            return $result[0];
        }
        return null;
    }
    
    public function createUser($email, $password, $username) {
    $url = $this->url . '/auth/v1/signup';
    $data = [
        'email' => $email,
        'password' => $password,
        'data' => [
            'full_name' => $username
        ]
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'apikey: ' . $this->key
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    $result = json_decode($response, true);
    
    if ($httpCode == 200 && isset($result['access_token'])) {
        $profileData = [
            'id' => $result['user']['id'],
            'email' => $email,
            'full_name' => $username
        ];
        $this->request('POST', 'profiles', $profileData);
        
        return [
            'success' => true,
            'user' => [
                'id' => $result['user']['id'],
                'email' => $result['user']['email']
            ]
        ];
    }
    
    return ['success' => false, 'error' => $result['msg'] ?? 'Ошибка регистрации'];
}
    
    public function loginUser($email, $password) {
        $url = $this->url . '/auth/v1/token?grant_type=password';
        $data = [
            'email' => $email,
            'password' => $password
        ];
        
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'apikey: ' . $this->key
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        $result = json_decode($response, true);
        
        if ($httpCode == 200 && isset($result['access_token'])) {
            $_SESSION['access_token'] = $result['access_token'];
            
            $profile = $this->getProfile($result['user']['id']);
            
            return [
                'success' => true,
                'user' => [
                    'id' => $result['user']['id'],
                    'email' => $result['user']['email'],
                    'full_name' => $profile['full_name'] ?? $result['user']['email']
                ]
            ];
        }
        
        $errorMsg = $result['error_description'] ?? $result['msg'] ?? 'Неверный email или пароль';
        return ['success' => false, 'error' => $errorMsg];
    }
    
    public function getProfile($user_id) {
        $params = ['id' => 'eq.' . $user_id];
        $result = $this->request('GET', 'profiles', null, $params);
        
        if ($result && !isset($result['error']) && !empty($result)) {
            return $result[0];
        }
        return null;
    }
    
    // ============ КОМАНДЫ ============
    
    public function getUserTeams($user_id) {
        $params = [
            'user_id' => 'eq.' . $user_id,
            'select' => 'team_id,teams(*),role'
        ];
        $result = $this->request('GET', 'team_members', null, $params);
        
        $teams = [];
        if ($result && !isset($result['error']) && is_array($result)) {
            foreach ($result as $item) {
                if (isset($item['teams'])) {
                    $team = $item['teams'];
                    $team['user_role'] = $item['role'];
                    $teams[] = $team;
                }
            }
        }
        return $teams;
    }
    
    public function createTeam($name, $description, $user_id) {
        $teamData = [
            'name' => $name,
            'description' => $description,
            'created_by' => $user_id
        ];
        
        $team = $this->request('POST', 'teams', $teamData);
        
        if (!$team || isset($team['error'])) {
            error_log("Create team error: " . print_r($team, true));
            return false;
        }
        
        $teamId = null;
        if (is_array($team) && isset($team[0]['id'])) {
            $teamId = $team[0]['id'];
        } elseif (is_array($team) && isset($team['id'])) {
            $teamId = $team['id'];
        }
        
        if ($teamId) {
            $memberData = [
                'team_id' => $teamId,
                'user_id' => $user_id,
                'role' => 'owner'
            ];
            $this->request('POST', 'team_members', $memberData);
            return $teamId;
        }
        
        return false;
    }
    
    public function getTeamTasks($team_id) {
        $params = [
            'team_id' => 'eq.' . $team_id,
            'order' => 'position.asc'
        ];
        $tasks = $this->request('GET', 'tasks', null, $params);
        
        if ($tasks && !isset($tasks['error'])) {
            return $tasks;
        }
        return [];
    }
    
    public function getUserRoleInTeam($team_id, $user_id) {
        $params = [
            'team_id' => 'eq.' . $team_id,
            'user_id' => 'eq.' . $user_id,
            'select' => 'role'
        ];
        $result = $this->request('GET', 'team_members', null, $params);
        
        if ($result && !isset($result['error']) && !empty($result)) {
            return $result[0]['role'];
        }
        return 'member';
    }
    
    public function createTask($data) {
    $priority = $data['priority'] ?? 2;
    if (is_string($priority)) {
        switch ($priority) {
            case 'high':
                $priority = 1;
                break;
            case 'medium':
                $priority = 2;
                break;
            case 'low':
                $priority = 3;
                break;
            default:
                $priority = 2;
        }
    }
    
    $taskData = [
        'title' => $data['title'],
        'description' => $data['description'] ?? '',
        'status' => $data['status'] ?? 'pending',
        'priority' => $priority,
        'team_id' => $data['team_id'],
        'created_by' => $data['user_id'],
        'due_date' => $data['due_date'] ?? null,
        'position' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return $this->request('POST', 'tasks', $taskData);
}
    
    public function updateTaskStatus($task_id, $new_status) {
        $params = ['id' => 'eq.' . $task_id];
        $data = ['status' => $new_status];
        return $this->request('PATCH', 'tasks', $data, $params);
    }
    
    public function deleteTask($task_id) {
    $params = ['id' => 'eq.' . $task_id];
    return $this->request('DELETE', 'tasks', null, $params);
}


    
    // ============ ЛИЧНЫЕ ЗАДАЧИ ============
    
    public function getPersonalTasks($user_id, $status = null) {
        $params = [
            'user_id' => 'eq.' . $user_id,
            'order' => 'position.asc'
        ];
        
        if ($status) {
            $params['status'] = 'eq.' . $status;
        }
        
        $tasks = $this->request('GET', 'personal_tasks', null, $params);
        
        if ($tasks && !isset($tasks['error'])) {
            return $tasks;
        }
        return [];
    }
    
    public function createPersonalTask($data) {
    $priority = $data['priority'] ?? 2;
    if (is_string($priority)) {
        switch ($priority) {
            case 'high':
                $priority = 1;
                break;
            case 'medium':
                $priority = 2;
                break;
            case 'low':
                $priority = 3;
                break;
            default:
                $priority = 2;
        }
    }
    
    $taskData = [
        'user_id' => $data['user_id'],
        'title' => $data['title'],
        'description' => $data['description'] ?? '',
        'status' => $data['status'] ?? 'pending',
        'priority' => $priority,
        'due_date' => $data['due_date'] ?? null,
        'position' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    return $this->request('POST', 'personal_tasks', $taskData);
}
    
    public function updatePersonalTaskStatus($task_id, $new_status) {
        $params = ['id' => 'eq.' . $task_id];
        $data = ['status' => $new_status];
        return $this->request('PATCH', 'personal_tasks', $data, $params);
    }
    
    public function deletePersonalTask($task_id) {
    $params = ['id' => 'eq.' . $task_id];
    return $this->request('DELETE', 'personal_tasks', null, $params);
}
    
    // ============ ПОЛУЧЕНИЕ И ОБНОВЛЕНИЕ ЗАДАЧ (ДЛЯ РЕДАКТИРОВАНИЯ) ============
    
    public function getTaskById($task_id, $table = 'tasks') {
        $params = ['id' => 'eq.' . $task_id];
        $result = $this->request('GET', $table, null, $params);
        
        if ($result && !isset($result['error']) && !empty($result)) {
            return $result[0];
        }
        return null;
    }
    
    public function updateTask($task_id, $data) {
        $params = ['id' => 'eq.' . $task_id];
        return $this->request('PATCH', 'tasks', $data, $params);
    }
    
    public function updatePersonalTask($task_id, $data) {
        $params = ['id' => 'eq.' . $task_id];
        return $this->request('PATCH', 'personal_tasks', $data, $params);
    }
    // ============ УПРАВЛЕНИЕ КОМАНДОЙ ============

public function getTeamMembers($team_id) {
    $params = [
        'team_id' => 'eq.' . $team_id,
        'select' => 'user_id,role,profiles(id,email,full_name)'
    ];
    $result = $this->request('GET', 'team_members', null, $params);
    
    $members = [];
    if ($result && !isset($result['error']) && is_array($result)) {
        foreach ($result as $item) {
            $members[] = [
                'user_id' => $item['user_id'],
                'role' => $item['role'],
                'email' => $item['profiles']['email'] ?? '',
                'full_name' => $item['profiles']['full_name'] ?? $item['profiles']['email'] ?? ''
            ];
        }
    }
    return $members;
}

public function inviteToTeam($team_id, $email, $inviter_id) {
    // Проверяем права (только owner может приглашать)
    $user_role = $this->getUserRoleInTeam($team_id, $inviter_id);
    if ($user_role !== 'owner') {
        return ['success' => false, 'error' => 'Только руководитель может приглашать участников'];
    }
    
    // Ищем пользователя по email
    $user = $this->findUserByEmail($email);
    if (!$user) {
        return ['success' => false, 'error' => 'Пользователь с таким email не найден'];
    }
    
    // Проверяем, не состоит ли уже в команде
    $params = [
        'team_id' => 'eq.' . $team_id,
        'user_id' => 'eq.' . $user['id']
    ];
    $existing = $this->request('GET', 'team_members', null, $params);
    if ($existing && !isset($existing['error']) && !empty($existing)) {
        return ['success' => false, 'error' => 'Пользователь уже состоит в команде'];
    }
    
    // Добавляем в команду
    $memberData = [
        'team_id' => $team_id,
        'user_id' => $user['id'],
        'role' => 'member'
    ];
    $result = $this->request('POST', 'team_members', $memberData);
    
    if (!isset($result['error'])) {
        return ['success' => true];
    }
    return ['success' => false, 'error' => 'Ошибка при добавлении в команду'];
}

public function changeMemberRole($team_id, $member_id, $new_role, $current_user_id) {
    // Проверяем права текущего пользователя
    $user_role = $this->getUserRoleInTeam($team_id, $current_user_id);
    if ($user_role !== 'owner') {
        return ['success' => false, 'error' => 'Только руководитель может менять роли'];
    }
    
    // Нельзя менять роль владельца
    $member_role = $this->getUserRoleInTeam($team_id, $member_id);
    if ($member_role === 'owner') {
        return ['success' => false, 'error' => 'Нельзя изменить роль руководителя'];
    }
    
    $params = ['id' => 'eq.' . $team_id, 'user_id' => 'eq.' . $member_id];
    $data = ['role' => $new_role];
    $result = $this->request('PATCH', 'team_members', $data, $params);
    
    if (!isset($result['error'])) {
        return ['success' => true];
    }
    return ['success' => false, 'error' => 'Ошибка изменения роли'];
}

public function removeMemberFromTeam($team_id, $member_id, $current_user_id) {
    // Проверяем права
    $user_role = $this->getUserRoleInTeam($team_id, $current_user_id);
    if ($user_role !== 'owner') {
        return ['success' => false, 'error' => 'Только руководитель может удалять участников'];
    }
    
    // Нельзя удалить владельца
    $member_role = $this->getUserRoleInTeam($team_id, $member_id);
    if ($member_role === 'owner') {
        return ['success' => false, 'error' => 'Нельзя удалить руководителя команды'];
    }
    
    $params = ['team_id' => 'eq.' . $team_id, 'user_id' => 'eq.' . $member_id];
    $result = $this->request('DELETE', 'team_members', null, $params);
    
    if (!isset($result['error'])) {
        return ['success' => true];
    }
    return ['success' => false, 'error' => 'Ошибка удаления участника'];
}

public function deleteTeam($team_id, $current_user_id) {
    // Проверяем права
    $user_role = $this->getUserRoleInTeam($team_id, $current_user_id);
    if ($user_role !== 'owner') {
        return ['success' => false, 'error' => 'Только руководитель может удалить команду'];
    }
    
    // Удаляем всех участников
    $params = ['team_id' => 'eq.' . $team_id];
    $this->request('DELETE', 'team_members', null, $params);
    
    // Удаляем команду
    $params = ['id' => 'eq.' . $team_id];
    $result = $this->request('DELETE', 'teams', null, $params);
    
    if (!isset($result['error'])) {
        return ['success' => true];
    }
    return ['success' => false, 'error' => 'Ошибка удаления команды'];
}
}

// ============ ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ ============

function getUserTeams($user_id) {
    $db = new Database();
    return $db->getUserTeams($user_id);
}

function getTeamTasks($team_id) {
    $db = new Database();
    return $db->getTeamTasks($team_id);
}

function getUserRoleInTeam($team_id, $user_id) {
    $db = new Database();
    return $db->getUserRoleInTeam($team_id, $user_id);
}

function getPersonalTasks($user_id) {
    $db = new Database();
    return $db->getPersonalTasks($user_id);
}

function updateTaskStatus($task_id, $new_status) {
    $db = new Database();
    return $db->updateTaskStatus($task_id, $new_status);
}

function updatePersonalTaskStatus($task_id, $new_status) {
    $db = new Database();
    return $db->updatePersonalTaskStatus($task_id, $new_status);
}
?>