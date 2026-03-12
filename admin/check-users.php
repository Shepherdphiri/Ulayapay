<?php
require_once 'includes/config.php';
require_once 'includes/db.php';

echo "<h2>UlayaPay - Database User Check</h2>";

try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    echo "<p style='color: green;'>✓ Database connected successfully!</p>";
    
    // Check if users table exists and has records
    $result = $conn->query("SHOW TABLES LIKE 'users'");
    if ($result->num_rows == 0) {
        echo "<p style='color: red;'>✗ Users table does not exist!</p>";
        echo "<p>Please run the database schema first.</p>";
        exit;
    }
    
    // Count total users
    $result = $conn->query("SELECT COUNT(*) as total FROM users");
    $row = $result->fetch_assoc();
    echo "<p>Total users in database: <strong>" . $row['total'] . "</strong></p>";
    
    // Check for test user
    $email = 'test@example.com';
    $stmt = $conn->prepare("SELECT id, email, first_name, last_name, email_verified, status, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "<p style='color: green;'>✓ Test user found!</p>";
        echo "<pre>";
        print_r([
            'id' => $user['id'],
            'email' => $user['email'],
            'name' => $user['first_name'] . ' ' . $user['last_name'],
            'verified' => $user['email_verified'] ? 'Yes' : 'No',
            'status' => $user['status'],
            'password_hash' => substr($user['password'], 0, 20) . '...'
        ]);
        echo "</pre>";
        
        // Test password verification
        $testPassword = 'Test@123';
        if (password_verify($testPassword, $user['password'])) {
            echo "<p style='color: green;'>✓ Password 'Test@123' is CORRECT!</p>";
        } else {
            echo "<p style='color: red;'>✗ Password 'Test@123' is INCORRECT!</p>";
            echo "<p>Hash in database: " . $user['password'] . "</p>";
        }
    } else {
        echo "<p style='color: red;'>✗ Test user (test@example.com) not found!</p>";
    }
    
    // List all users
    echo "<h3>All Users in Database:</h3>";
    $result = $conn->query("SELECT id, email, first_name, last_name, status FROM users LIMIT 10");
    if ($result->num_rows > 0) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>ID</th><th>Email</th><th>Name</th><th>Status</th></tr>";
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . $row['email'] . "</td>";
            echo "<td>" . $row['first_name'] . " " . $row['last_name'] . "</td>";
            echo "<td>" . $row['status'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No users found.</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>