<?php
/**
 * TravianZ1 Test Bootstrap
 * 
 * This file is executed before any tests run and sets up the testing environment.
 */

// Set error reporting for tests
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define test constants
define('TESTING', true);
define('TEST_ROOT', __DIR__);
define('PROJECT_ROOT', dirname(__DIR__));

// Load Composer autoloader
require_once PROJECT_ROOT . '/vendor/autoload.php';

// Load environment variables for testing
if (file_exists(PROJECT_ROOT . '/.env.testing')) {
    $dotenv = Dotenv\Dotenv::createImmutable(PROJECT_ROOT, '.env.testing');
    $dotenv->load();
} elseif (file_exists(PROJECT_ROOT . '/.env')) {
    $dotenv = Dotenv\Dotenv::createImmutable(PROJECT_ROOT);
    $dotenv->load();
}

// Set up test database configuration
$_ENV['DB_HOST'] = $_ENV['DB_HOST'] ?? 'localhost';
$_ENV['DB_PORT'] = $_ENV['DB_PORT'] ?? '3306';
$_ENV['DB_NAME'] = $_ENV['DB_NAME'] ?? 'travianz_test';
$_ENV['DB_USER'] = $_ENV['DB_USER'] ?? 'travian';
$_ENV['DB_PASS'] = $_ENV['DB_PASS'] ?? 'travianpass';

// Include legacy configuration for compatibility
if (file_exists(PROJECT_ROOT . '/GameEngine/config.php')) {
    include_once PROJECT_ROOT . '/GameEngine/config.php';
}

// Set up session handling for tests
if (!session_id()) {
    session_start();
}

// Helper functions for tests
function getTestDatabaseConnection() {
    $host = $_ENV['DB_HOST'];
    $port = $_ENV['DB_PORT'];
    $dbname = $_ENV['DB_NAME'];
    $username = $_ENV['DB_USER'];
    $password = $_ENV['DB_PASS'];
    
    try {
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        throw new Exception("Test database connection failed: " . $e->getMessage());
    }
}

function cleanTestDatabase() {
    $pdo = getTestDatabaseConnection();
    
    // Get all tables
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    
    // Disable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
    
    // Truncate all tables
    foreach ($tables as $table) {
        $pdo->exec("TRUNCATE TABLE `$table`");
    }
    
    // Re-enable foreign key checks
    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
}

function createTestUser($username = 'testuser', $password = 'testpass', $email = 'test@example.com') {
    $pdo = getTestDatabaseConnection();
    
    $hashedPassword = md5($password); // Legacy hash for compatibility
    
    $stmt = $pdo->prepare("
        INSERT INTO users (username, password, email, timestamp, access, plus, goldclub, protect, quest, gpack, cp, village) 
        VALUES (?, ?, ?, ?, 1, 0, 0, 0, '0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0', 1, '[]', 1)
    ");
    
    $stmt->execute([$username, $hashedPassword, $email, time()]);
    
    return $pdo->lastInsertId();
}

function createTestVillage($userId, $x = 0, $y = 0, $name = 'Test Village') {
    $pdo = getTestDatabaseConnection();
    
    $stmt = $pdo->prepare("
        INSERT INTO vdata (wref, owner, name, x, y, capital, pop, cp, celebration, wood, clay, iron, crop, maxstore, maxcrop, loyalty, type, natar) 
        VALUES (?, ?, ?, ?, ?, 1, 2, 1, 0, 750, 750, 750, 750, 800, 800, 100, 1, 0)
    ");
    
    $wref = ($x + 200) + ($y + 200) * 401; // Calculate world reference
    $stmt->execute([$wref, $userId, $name, $x, $y]);
    
    return $wref;
}

// Set up PHPUnit test listener for database cleanup
class DatabaseTestListener implements PHPUnit\Framework\TestListener
{
    public function startTest(PHPUnit\Framework\Test $test): void
    {
        if (method_exists($test, 'needsDatabase') && $test->needsDatabase()) {
            cleanTestDatabase();
        }
    }
}

echo "TravianZ1 Test Bootstrap loaded successfully\n";
?>
