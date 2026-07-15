<?php
/**
 * Diagnostic: Check pattern_calculations table and fix delete
 */
require_once dirname(__DIR__) . '/app/config/app.php';
require_once APP_PATH . '/config/Database.php';

header('Content-Type: text/plain; charset=utf-8');

try {
    $pdo = Database::getInstance()->getConnection();
    
    // List all tables
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo "=== TABLES IN DATABASE ===\n";
    echo implode("\n", $tables) . "\n\n";
    
    // Check if pattern_calculations exists
    if (in_array('pattern_calculations', $tables)) {
        echo "=== pattern_calculations STRUCTURE ===\n";
        $cols = $pdo->query('DESCRIBE pattern_calculations')->fetchAll();
        foreach ($cols as $col) {
            echo "{$col['Field']} ({$col['Type']}) - Default: {$col['Default']}\n";
        }
        echo "\n=== SAMPLE ROWS ===\n";
        $rows = $pdo->query('SELECT id, user_id, pattern_type, pattern_name, created_at FROM pattern_calculations LIMIT 10')->fetchAll();
        foreach ($rows as $r) {
            echo "ID={$r['id']}, user={$r['user_id']}, type={$r['pattern_type']}, name={$r['pattern_name']}, created={$r['created_at']}\n";
        }
    } else {
        echo "TABLE pattern_calculations DOES NOT EXIST!\n";
        echo "Creating table now...\n";
        
        $pdo->exec("CREATE TABLE IF NOT EXISTS pattern_calculations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            pattern_type VARCHAR(50) NOT NULL,
            pattern_name VARCHAR(255) DEFAULT NULL,
            measurements TEXT NOT NULL,
            results TEXT,
            notes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        
        echo "Table created successfully!\n";
    }
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
