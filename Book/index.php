<?php
require_once 'db.php';

$sql = "SELECT * FROM courses";

$stmt = $pdo->query($sql);

?>

<!DOCTYPE html>
<html>

<head>

    <title>Course List</title>

</head>

<body>

<h1>Available Courses</h1>

<table border="1" cellpadding="10">

    <tr>

        <th>Course ID</th>
        <th>Course Name</th>
        <th>Credit</th>
        <th>Action</th>

    </tr>


    <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { ?>

    <tr>

        <td>
            <?php echo $row['course_id']; ?>
        </td>

        <td>
            <?php echo $row['course_name']; ?>
        </td>

        <td>
            <?php echo $row['credit']; ?>
        </td>

        <td>

            <a href="profile.php?course_id=<?php echo $row['course_id']; ?>">
                Take the Course
            </a>
// In Line 54 add course_id inside $row
        </td>

    </tr>

    <?php } ?>

</table>

</body>

</html>