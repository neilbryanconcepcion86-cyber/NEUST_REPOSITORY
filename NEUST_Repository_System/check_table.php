<?php
require_once 'config/db_connect.php';

// Check if research table exists and get its structure
echo "Checking research table structure...\n";

$result = $conn->query("SHOW TABLES LIKE 'research'");
if ($result && $result->num_rows > 0) {
    echo "research table exists!\n\n";
    
    $result = $conn->query("DESCRIBE research");
    if ($result) {
        echo "research table columns:\n";
        while ($row = $result->fetch_assoc()) {
            echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
    }
} else {
    echo "research table does not exist!\n";
}

echo "\n\nChecking research_projects table...\n";
$result = $conn->query("SHOW TABLES LIKE 'research_projects'");
if ($result && $result->num_rows > 0) {
    echo "research_projects table exists!\n\n";
    
    $result = $conn->query("DESCRIBE research_projects");
    if ($result) {
        echo "research_projects table columns:\n";
        while ($row = $result->fetch_assoc()) {
            echo "- " . $row['Field'] . " (" . $row['Type'] . ")\n";
        }
    }
} else {
    echo "research_projects table does not exist!\n";
}

$conn->close();
?>