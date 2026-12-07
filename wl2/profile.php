<?php
include "db.php";

$course_id = $_GET['course_id'];

$sql = "SELECT * FROM courses WHERE course_id = ?";

$stmt = $pdo->prepare($sql);

$stmt->execute([$course_id]);

$course = $stmt->fetch(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>

<head>

    <title>Course Details</title>

    <style>

        #modal {

            display: none;

            border: 1px solid black;

            padding: 20px;

            width: 300px;

            background-color: lightgray;

        }

    </style>

</head>

<body>


<h1>Course Details</h1>


<p>

    <b>Course ID:</b>

    <?php echo $course['course_id']; ?>

</p>


<p>

    <b>Course Name:</b>

    <?php echo $course['course_name']; ?>

</p>


<p>

    <b>Credit:</b>

    <?php echo $course['credit']; ?>

</p>


<br>


<button onclick="showModal()">

    Take This Course

</button>


<!-- Modal -->

<div id="modal">

    <h3>Course Registration</h3>


    <p>

        You have selected:

        <?php echo $course['course_name']; ?>

    </p>


    <form action="register.php" method="POST">


        <input
            type="hidden"
            name="course_id"
            value="<?php echo $course['course_id']; ?>"
        >


        <label>

            Student ID:

        </label>


        <input
            type="text"
            name="student_id"
            required
        >


        <br><br>


        <input
            type="submit"
            value="Confirm Course"
        >


    </form>

</div>


<script>

function showModal() {
    document.getElementById("modal").style.display = "block";
}
// Hide Modal
function closeModal() {

    document.getElementById("modal").style.display = "none";

}

</script>


</body>

</html>