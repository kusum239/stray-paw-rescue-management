<?php
require_once __DIR__ . "/includes/rescue_common.php";

echo "<pre>";
echo "Folder: " . __DIR__ . "\n\n";

$result = $conn->query("
    SELECT r.request_id, r.status, a.animal_id
    FROM rescue_requests r
    LEFT JOIN rescued_animals a ON a.request_id = r.request_id
");
print_r($result->fetch_all(MYSQLI_ASSOC));

$file = file_get_contents(__DIR__ . "/rescue_details.php");
echo "\nDetails page reads request_id: ";
echo strpos($file, "request_id") !== false ? "YES" : "NO";
echo "</pre>";