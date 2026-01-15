<?php
// functions.php - Complete updated version
include 'db.php';

function secure_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $conn->real_escape_string($data);
}

function execute_query($sql, $params = [], $types = "") {
    global $conn;
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return ["error" => $conn->error];
    }
    
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    $result = $stmt->execute();
    if (!$result) {
        return ["error" => $stmt->error];
    }
    
    // For SELECT queries
    if (stripos($sql, 'SELECT') === 0) {
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = $row;
        }
        $stmt->close();
        return $data;
    }
    
    // For INSERT, UPDATE, DELETE
    $affected_rows = $stmt->affected_rows;
    $insert_id = $stmt->insert_id;
    $stmt->close();
    
    return [
        "affected_rows" => $affected_rows,
        "insert_id" => $insert_id
    ];
}

// Role checking functions
function is_admin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == ROLE_ADMIN;
}

function is_manager() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], [ROLE_ADMIN, ROLE_MANAGER]);
}

function is_user() {
    return isset($_SESSION['role']);
}

// Get categories by type
function get_categories($type) {
    $sql = "SELECT * FROM categories WHERE type = ? ORDER BY name";
    return execute_query($sql, [$type], "s");
}

// Format currency
function format_currency($amount) {
    return CURRENCY_SYMBOL . number_format($amount, 2);
}

// Redirect with message
function redirect_with_message($url, $message, $type = 'success') {
    $_SESSION['flash_message'] = '<div class="alert alert-' . $type . '">' . $message . '</div>';
    header('Location: ' . $url);
    exit;
}

// Display flash message
function display_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        echo $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
    }
}
?>