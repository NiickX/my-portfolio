<?php
include "conn.php";

// Get the search and filters
$search    = isset($_GET["search"]) ? trim($_GET["search"]) : "";
$search_by = isset($_GET["search_by"]) ? $_GET["search_by"] : "all";
$active    = isset($_GET["active"]) ? $_GET["active"] : "all";
$deleted   = isset($_GET["deleted"]) ? $_GET["deleted"] : "0";

// Columns that can be searched
$columns = ["StudentID", "LastName", "FirstName", "MiddleName", "Year", "Course", "Section"];

$sql    = "SELECT * FROM students WHERE 1=1";
$types  = "";
$values = [];

// Filter: Deleted (0 = not deleted, 1 = deleted, all = everything)
if ($deleted == "0" || $deleted == "1") {
    $sql .= " AND Deleted = ?";
    $types .= "i";
    $values[] = (int) $deleted;
}

// Filter: IsActive
if ($active == "0" || $active == "1") {
    $sql .= " AND IsActive = ?";
    $types .= "i";
    $values[] = (int) $active;
}

// Search
if ($search != "") {
    $like = "%" . $search . "%";

    if (in_array($search_by, $columns)) {
        $sql .= " AND `$search_by` LIKE ?";
        $types .= "s";
        $values[] = $like;
    } else {
        // Search all fields
        $sql .= " AND (StudentID LIKE ? OR LastName LIKE ? OR FirstName LIKE ? OR MiddleName LIKE ?
                  OR `Year` LIKE ? OR Course LIKE ? OR Section LIKE ?)";
        $types .= "sssssss";
        for ($i = 0; $i < 7; $i++) {
            $values[] = $like;
        }
    }
}

$sql .= " ORDER BY LastName, FirstName";

$stmt = mysqli_prepare($conn, $sql);
if ($types != "") {
    mysqli_stmt_bind_param($stmt, $types, ...$values);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$total  = mysqli_num_rows($result);

// Message after add / update / delete
$messages = [
    "added"    => "Student registered successfully!",
    "updated"  => "Student updated successfully.",
    "deleted"  => "Student deleted.",
    "restored" => "Student restored.",
];
$msg = isset($_GET["msg"]) && isset($messages[$_GET["msg"]]) ? $messages[$_GET["msg"]] : "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Students</title>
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
  <div class="container">
    <a class="back" href="index.html">&larr; Back to Portfolio</a>
    <h1>Student Registration</h1>

    <?php if ($msg != "") { ?>
      <p class="message"><?php echo h($msg); ?></p>
    <?php } ?>

    <!-- SEARCH and FILTERS -->
    <form method="get" action="students.php" class="search-form">
      <input type="text" name="search" placeholder="Search..." value="<?php echo h($search); ?>">

      <select name="search_by">
        <option value="all">All fields</option>
        <?php foreach ($columns as $col) { ?>
          <option value="<?php echo $col; ?>" <?php if ($search_by == $col) echo "selected"; ?>>
            <?php echo $col; ?>
          </option>
        <?php } ?>
      </select>

      <select name="active">
        <option value="all" <?php if ($active == "all") echo "selected"; ?>>IsActive: All</option>
        <option value="1" <?php if ($active == "1") echo "selected"; ?>>Active</option>
        <option value="0" <?php if ($active == "0") echo "selected"; ?>>Inactive</option>
      </select>

      <select name="deleted">
        <option value="0" <?php if ($deleted == "0") echo "selected"; ?>>Hide deleted</option>
        <option value="1" <?php if ($deleted == "1") echo "selected"; ?>>Deleted only</option>
        <option value="all" <?php if ($deleted == "all") echo "selected"; ?>>Show all</option>
      </select>

      <button type="submit">Search</button>
      <a class="button gray" href="students.php">Reset</a>
    </form>

    <p><a class="button" href="add.php">+ Add Student</a></p>
    <p><?php echo $total; ?> record(s) found</p>

    <!-- TABLE VIEW -->
    <div class="table-box">
      <table>
        <tr>
          <th>Student ID</th>
          <th>Last Name</th>
          <th>First Name</th>
          <th>Middle Name</th>
          <th>Birthday</th>
          <th>Year</th>
          <th>Course</th>
          <th>Section</th>
          <th>Status</th>
          <th>Action</th>
        </tr>

        <?php if ($total == 0) { ?>
          <tr><td colspan="10">No records found.</td></tr>
        <?php } ?>

        <?php while ($row = mysqli_fetch_assoc($result)) { ?>
          <tr>
            <td><?php echo h($row["StudentID"]); ?></td>
            <td><?php echo h($row["LastName"]); ?></td>
            <td><?php echo h($row["FirstName"]); ?></td>
            <td><?php echo h($row["MiddleName"]); ?></td>
            <td><?php echo date("M d, Y", strtotime($row["Birthday"])); ?></td>
            <td><?php echo h($row["Year"]); ?></td>
            <td><?php echo h($row["Course"]); ?></td>
            <td><?php echo h($row["Section"]); ?></td>
            <td>
              <?php
                if ($row["Deleted"] == 1) {
                    echo "Deleted";
                } elseif ($row["IsActive"] == 1) {
                    echo "Active";
                } else {
                    echo "Inactive";
                }
              ?>
            </td>
            <td>
              <a class="button small" href="edit.php?id=<?php echo (int) $row["Id"]; ?>">Edit</a>

              <?php if ($row["Deleted"] == 1) { ?>
                <form method="post" action="restore.php" class="inline"
                      onsubmit="return confirm('Are you sure you want to restore this data?');">
                  <input type="hidden" name="id" value="<?php echo (int) $row["Id"]; ?>">
                  <button type="submit" class="small">Restore</button>
                </form>
              <?php } else { ?>
                <form method="post" action="delete.php" class="inline"
                      onsubmit="return confirm('Are you sure you want to delete this data?');">
                  <input type="hidden" name="id" value="<?php echo (int) $row["Id"]; ?>">
                  <button type="submit" class="small red">Delete</button>
                </form>
              <?php } ?>
            </td>
          </tr>
        <?php } ?>
      </table>
    </div>
  </div>
  <script src="script.js"></script>
</body>
</html>