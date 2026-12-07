<?php
// Database connection using PDO
$host = "localhost";
$dbname = "section2";
$username = "root";
$password = ""; // default for XAMPP/WAMP

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// Get form data
$name = $_POST['name'];
$gender = $_POST['gender'];

// Create concatenated field
$name_gender = $name . "_" . $gender;

// Insert into database
$sql = "INSERT INTO users (name, gender, name_gender) VALUES (:name, :gender, :name_gender)";
$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':name'        => $name,
    ':gender'      => $gender,
    ':name_gender' => $name_gender
]);

echo "Record inserted successfully!";
?>
