<?php

require_once "includes/auth.php";
require_once "config/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$user_id = (int) $_SESSION["user_id"];
$request_id = (int) ($_GET["id"] ?? 0);

try {
    $conn->begin_transaction();

    // Users can only delete their own reports
    $stmt = $conn->prepare("
        DELETE FROM rescue_requests
        WHERE request_id = ? AND user_id = ?
    ");
    $stmt->bind_param("ii", $request_id, $user_id);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();

    // Close the gaps in request_id
    if ($deleted) {
        $conn->query("SET @n := 0");
        $conn->query("
            UPDATE rescue_requests
            SET request_id = (@n := @n + 1)
            ORDER BY request_id ASC
        ");
    }

    $conn->commit();

    // Must run after commit: ALTER TABLE commits automatically
    if ($deleted) {
        $conn->query("ALTER TABLE rescue_requests AUTO_INCREMENT = 1");
    }
} catch (mysqli_sql_exception $e) {
    $conn->rollback();
    error_log($e->getMessage());
    die("Could not delete the request.");
}

header("Location: dashboard.php");
exit();