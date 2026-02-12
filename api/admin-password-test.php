<?php
/**
 * Admin Password Verification Test
 * 
 * This file helps verify that the admin password is correctly hashed
 * and that password_verify() works correctly
 */

// The password hash from database_schema.sql
$storedHash = '$2y$10$WjZGbGW8YmwBWrZvr3R7BuQqAjJVHFmWj0K0K7lY8qQqQqQqQqQqQ';

// The plain text password that should work
$plainPassword = 'AdminPass123';

// Alternative password to test
$wrongPassword = 'wrongpassword';

echo "<h2>Admin Password Verification Test</h2>";
echo "<hr>";

// Test 1: Check if hash is valid
echo "<h3>Test 1: Stored Hash</h3>";
echo "<p>Stored Hash: <code>" . htmlspecialchars($storedHash) . "</code></p>";

// Check if it's a valid bcrypt hash
$isValidHash = (substr($storedHash, 0, 4) === '$2y$' || 
                substr($storedHash, 0, 4) === '$2a$' || 
                substr($storedHash, 0, 4) === '$2b$');
echo "<p>Is Valid Bcrypt Hash: <strong>" . ($isValidHash ? "YES ✓" : "NO ✗") . "</strong></p>";

// Test 2: Verify correct password
echo "<h3>Test 2: Verify Correct Password</h3>";
echo "<p>Testing password: <code>AdminPass123</code></p>";

if (password_verify($plainPassword, $storedHash)) {
    echo "<p style='color: green;'>✓ <strong>Password matches!</strong></p>";
    echo "<p>Status: LOGIN WILL SUCCEED</p>";
} else {
    echo "<p style='color: red;'>✗ Password does NOT match!</p>";
    echo "<p>Status: LOGIN WILL FAIL</p>";
}

// Test 3: Verify wrong password
echo "<h3>Test 3: Verify Wrong Password</h3>";
echo "<p>Testing password: <code>" . htmlspecialchars($wrongPassword) . "</code></p>";

if (password_verify($wrongPassword, $storedHash)) {
    echo "<p style='color: red;'>✗ WARNING: Wrong password matched! This shouldn't happen!</p>";
} else {
    echo "<p style='color: green;'>✓ Wrong password correctly rejected</p>";
}

// Test 4: Check PHP version and password_verify availability
echo "<h3>Test 4: System Info</h3>";
echo "<p>PHP Version: <code>" . phpversion() . "</code></p>";
echo "<p>password_verify() Available: <strong>" . (function_exists('password_verify') ? "YES ✓" : "NO ✗") . "</strong></p>";
echo "<p>password_hash() Available: <strong>" . (function_exists('password_hash') ? "YES ✓" : "NO ✗") . "</strong></p>";

// Test 5: Generate new hash for testing
echo "<h3>Test 5: Generate New Hash</h3>";
$newHash = password_hash('AdminPass123', PASSWORD_DEFAULT);
echo "<p>New Hash: <code>" . htmlspecialchars($newHash) . "</code></p>";
echo "<p>Note: Each hash is unique even for the same password (bcrypt includes salt)</p>";

// Test 6: Info for database update
echo "<h3>Test 6: Update Database (if needed)</h3>";
echo "<p>If login doesn't work, update the admin user with a new hash:</p>";
echo "<pre style='background: #f0f0f0; padding: 10px; border-radius: 5px;'>
UPDATE admin_users 
SET password_hash = '" . htmlspecialchars($newHash) . "' 
WHERE username = 'admin';
</pre>";

echo "<hr>";
echo "<h3>Conclusion</h3>";

if (password_verify($plainPassword, $storedHash)) {
    echo "<p style='color: green; font-size: 16px;'><strong>✓ LOGIN SHOULD WORK</strong></p>";
    echo "<p>You can use:</p>";
    echo "<ul>";
    echo "<li><strong>Username:</strong> admin</li>";
    echo "<li><strong>Password:</strong> AdminPass123</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red; font-size: 16px;'><strong>✗ LOGIN WILL FAIL</strong></p>";
    echo "<p>The password hash in the database doesn't match 'AdminPass123'.</p>";
    echo "<p>Options:</p>";
    echo "<ol>";
    echo "<li>Use the SQL from Test 6 to update the password hash</li>";
    echo "<li>Try a different password</li>";
    echo "<li>Check the database_schema.sql for actual credentials</li>";
    echo "</ol>";
}
?>

<style>
body {
    font-family: Arial, sans-serif;
    max-width: 800px;
    margin: 40px auto;
    padding: 20px;
    background: #f5f5f5;
}
h2, h3 {
    color: #1d3557;
}
code {
    background: #eee;
    padding: 2px 6px;
    border-radius: 3px;
    font-family: 'Courier New', monospace;
}
pre {
    overflow-x: auto;
}
</style>
