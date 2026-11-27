<?php
include "conn.php";

// Bring back the deleted record (Deleted = 0)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["id"])) {
    $id = (int) $_POST["id"];

    $stmt = mysqli_prepare($conn, "UPDATE students SET Deleted = 0 WHERE Id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
}

header("Location: students.php?msg=restored");
exit;