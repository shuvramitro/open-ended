<!DOCTYPE html>
<html>
<head>
    <title>Simple Form</title>
    <style>
        body {
            margin: 8px;
            font-family: "Times New Roman", serif;
            font-size: 28px;
        }

        form {
            margin: 0;
        }

        .name-row {
            margin: 12px 0 20px;
        }

        .name-row input {
            width: 250px;
            height: 35px;
            box-sizing: border-box;
            margin-left: 2px;
            font-family: "Times New Roman", serif;
            font-size: 22px;
        }

        .gender-row {
            margin: 0 0 26px;
        }

        .gender-row input {
            width: 18px;
            height: 18px;
            margin: 0 7px 0 18px;
            vertical-align: -2px;
        }

        input[type="submit"] {
            height: 35px;
            min-width: 78px;
            padding: 0 10px;
            font-family: "Times New Roman", serif;
            font-size: 20px;
            background: #efefef;
            border: 1px solid #767676;
            border-radius: 2px;
        }
    </style>
</head>
<body>
<form action="submit.php" method="POST">
    <div class="name-row">
        <label>Name:</label>
        <input type="text" name="name" required>
    </div>

    <div class="gender-row">
        <label>Gender:</label>
        <input type="radio" name="gender" value="Male" id="male" required>
        <label for="male">Male</label>
        <input type="radio" name="gender" value="Female" id="female" required>
        <label for="female">Female</label>
    </div>
    <input type="submit" value="Submit">
</form>

</body>
</html>
