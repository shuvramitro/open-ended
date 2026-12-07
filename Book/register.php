<?php

//include "db.php"; // Uncomment this line


$student_id = $_POST['student_id'];

$course_id = $_POST['course_id'];


$sql = "INSERT INTO registration
        (student_id, course_id)
        VALUES (?, ?)";


$stmt = $pdo->prepare($sql);


$stmt->execute([
    $student_id,
    $course_id
]);


echo "<h2>Course Registered Successfully!</h2>";

echo "Student ID: " . $student_id;

echo "<br>";

echo "Course ID: " . $course_id;

echo "<br><br>";

echo "<a href='index.php'>Back to Courses</a>";

?>