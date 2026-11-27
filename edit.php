<?php
include "conn.php";

// Get the id from the URL
$id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

// Find the student
$stmt = mysqli_prepare($conn, "SELECT * FROM students WHERE Id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result  = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);

// If not found, go back to the list
if (!$student) {
    header("Location: students.php");
    exit;
}

$errors = [];

// Fill in the current values of the record
$StudentID  = $student["StudentID"];
$LastName   = $student["LastName"];
$FirstName  = $student["FirstName"];
$MiddleName = $student["MiddleName"];
$Birthday   = substr($student["Birthday"], 0, 10);
$Year       = $student["Year"];
$Course     = $student["Course"];
$Section    = $student["Section"];
$IsActive   = $student["IsActive"];

// When Update is clicked
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $StudentID  = trim($_POST["StudentID"]);
    $LastName   = trim($_POST["LastName"]);
    $FirstName  = trim($_POST["FirstName"]);
    $MiddleName = trim($_POST["MiddleName"]);
    $Birthday   = trim($_POST["Birthday"]);
    $Year       = trim($_POST["Year"]);
    $Course     = trim($_POST["Course"]);
    $Section    = trim($_POST["Section"]);
    $IsActive   = $_POST["IsActive"] == "0" ? 0 : 1;

    if ($StudentID == "" || $LastName == "" || $FirstName == "" || $Birthday == ""
        || $Year == "" || $Course == "" || $Section == "") {
        $errors[] = "Please fill in all fields (Middle Name is optional).";
    }

    if ($StudentID != "" && !ctype_digit($StudentID)) {
        $errors[] = "Student ID must contain numbers only.";
    }

    if ($Year != "" && (!ctype_digit($Year) || strlen($Year) > 4)) {
        $errors[] = "Year must be a number (up to 4 digits).";
    }

    $parts = explode("-", $Birthday);
    if ($Birthday != "" && (count($parts) != 3 || !checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]))) {
        $errors[] = "Birthday is not a valid date.";
    }

    if (strlen($StudentID) > 255 || strlen($LastName) > 255 || strlen($FirstName) > 255 || strlen($MiddleName) > 255) {
        $errors[] = "Some fields are too long (255 characters max).";
    }
    if (strlen($Course) > 100) {
        $errors[] = "Course must be 100 characters or less.";
    }
    if (strlen($Section) > 50) {
        $errors[] = "Section must be 50 characters or less.";
    }

    // Student ID must be unique (except for this student's own)
    if ($StudentID != "") {
        $check = mysqli_prepare($conn, "SELECT Id FROM students WHERE StudentID = ? AND Id != ?");
        mysqli_stmt_bind_param($check, "si", $StudentID, $id);
        mysqli_stmt_execute($check);
        mysqli_stmt_store_result($check);
        if (mysqli_stmt_num_rows($check) > 0) {
            $errors[] = "Another student already has that Student ID.";
        }
    }

    if (count($errors) == 0) {
        $stmt = mysqli_prepare($conn, "UPDATE students SET
            StudentID = ?, LastName = ?, FirstName = ?, MiddleName = ?, Birthday = ?,
            `Year` = ?, Course = ?, Section = ?, IsActive = ?
            WHERE Id = ?");
        mysqli_stmt_bind_param($stmt, "sssssissii",
            $StudentID, $LastName, $FirstName, $MiddleName, $Birthday, $Year, $Course, $Section, $IsActive, $id);

        if (mysqli_stmt_execute($stmt)) {
            header("Location: students.php?msg=updated");
            exit;
        } else {
            $errors[] = "Could not update. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Update Student</title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;700&display=swap">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="registration.css">
</head>
<body>
  <!-- Same animated background as the portfolio -->
  <div class="depth-background" aria-hidden="true">
    <div class="depth-grid"></div>
    <div class="depth-orbit depth-orbit-one"><i></i><i></i><i></i></div>
    <div class="depth-orbit depth-orbit-two"><i></i><i></i><i></i></div>
    <div class="depth-frame depth-frame-one"><span></span></div>
    <div class="depth-frame depth-frame-two"><span></span></div>
  </div>
  <div class="container small-container">
    <a class="back" href="students.php"
       onclick="return confirm('Are you sure you want to cancel? Your changes will not be saved.');">&larr; Back to list</a>
    <h1>Update Student</h1>

    <?php foreach ($errors as $error) { ?>
      <p class="error"><?php echo h($error); ?></p>
    <?php } ?>

    <form method="post" action="edit.php?id=<?php echo $id; ?>"
          onsubmit="return confirm('Are you sure you want to update this data?');">
      <label>Student ID</label>
      <input type="text" name="StudentID" value="<?php echo h($StudentID); ?>"
             inputmode="numeric" pattern="[0-9]+" title="Numbers only"
             oninput="this.value = this.value.replace(/[^0-9]/g, '');" required>

      <label>Last Name</label>
      <input type="text" name="LastName" value="<?php echo h($LastName); ?>" required>

      <label>First Name</label>
      <input type="text" name="FirstName" value="<?php echo h($FirstName); ?>" required>

      <label>Middle Name (optional)</label>
      <input type="text" name="MiddleName" value="<?php echo h($MiddleName); ?>">

      <label>Birthday</label>
      <input type="date" name="Birthday" value="<?php echo h($Birthday); ?>" required>

      <label>Year</label>
      <input type="number" name="Year" min="1" max="9999" value="<?php echo h($Year); ?>" required>

      <label>Course</label>
      <input type="text" name="Course" value="<?php echo h($Course); ?>" required>

      <label>Section</label>
      <input type="text" name="Section" value="<?php echo h($Section); ?>" required>

      <label>Status</label>
      <select name="IsActive">
        <option value="1" <?php if ($IsActive == 1) echo "selected"; ?>>Active</option>
        <option value="0" <?php if ($IsActive == 0) echo "selected"; ?>>Inactive</option>
      </select>

      <div class="form-buttons">
        <button type="submit">Update</button>
        <a class="button gray" href="students.php"
           onclick="return confirm('Are you sure you want to cancel? Your changes will not be saved.');">Cancel</a>
      </div>
    </form>
  </div>
  <script src="script.js"></script>
</body>
</html>