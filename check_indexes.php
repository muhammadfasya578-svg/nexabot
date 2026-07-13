<?php
$db = new \PDO('mysql:host=mariadb;port=3306;dbname=nexabot', 'nexabot', 'nexabot_pass');

$tables = ['conversations', 'contacts', 'follow_up_customers'];

foreach ($tables as $table) {
    echo "=== Indexes in $table ===\n";
    $stmt = $db->query("SHOW INDEXES FROM $table");
    $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
    
    foreach ($rows as $row) {
        if ($row['Key_name'] !== 'PRIMARY') {
            echo $row['Key_name'] . ": " . $row['Column_name'] . "\n";
        }
    }
    echo "\n";
}
