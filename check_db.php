
<?php
require_once __DIR__ . '/config/config.php';

try {
    $db = Database::getInstance()->getConnection();

    echo "<h2>CampusCare Database Check</h2>";

    $database = $db->query("SELECT DATABASE()")->fetchColumn();

    echo "<p>Database aktif: <b>" . htmlspecialchars($database) . "</b></p>";

    echo "<h3>Kolom tabel users:</h3>";

    $columns = $db->query("SHOW COLUMNS FROM users")->fetchAll();

    echo "<ul>";
    foreach ($columns as $column) {
        echo "<li>" . htmlspecialchars($column['Field']) . "</li>";
    }
    echo "</ul>";

} catch (PDOException $e) {
    echo "Database error: " . htmlspecialchars($e->getMessage());
}
