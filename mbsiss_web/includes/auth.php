<?php
/**
 * Authentication Helper
 * Handles session management and login/logout logic.
 *
 * Default credentials:
 *   Username : admin
 *   Password : admin123
 */

session_start();

// ── Default admin credentials (change in production) ──────────────────────────
define('DEFAULT_USERNAME', 'admin');
define('DEFAULT_PASSWORD', 'admin123');  // plain-text; hash with password_hash() in production

function isLoggedIn(): bool {
    return isset($_SESSION['svms_user']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: index.php');
        exit;
    }
}

function attemptLogin(string $username, string $password): bool {
    // Check against the hard-coded default
    if ($username === DEFAULT_USERNAME && $password === DEFAULT_PASSWORD) {
        $_SESSION['svms_user']     = $username;
        $_SESSION['svms_role']     = 'Admin';
        $_SESSION['svms_fullname'] = 'School Administrator';
        return true;
    }

    // Also check the `users` table if it exists
    require_once __DIR__ . '/../config/database.php';
    $conn = getDBConnection();
    $stmt = $conn->prepare("SELECT password, role, full_name FROM users WHERE username = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            // Support both plain-text (legacy) and hashed passwords
            $valid = ($password === $row['password']) || password_verify($password, $row['password']);
            if ($valid) {
                $_SESSION['svms_user']     = $username;
                $_SESSION['svms_role']     = $row['role']      ?? 'Staff';
                $_SESSION['svms_fullname'] = $row['full_name'] ?? $username;
                $stmt->close();
                $conn->close();
                return true;
            }
        }
        $stmt->close();
    }
    $conn->close();
    return false;
}

function logout(): void {
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit;
}
