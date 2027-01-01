<?php

use Aws\S3\S3Client;
use Aws\Exception\AwsException;

require_once __DIR__ . '/vendor/autoload.php';

// AWS S3 configuration
$region = 'ap-south-1';
$bucket = 'aws_bucket_name';

// MySQL database configuration
$servername = 'localhost';
$username = 'db_user_name';
$password = 'db_user_password';
$dbname = 'db_name';

// Create database connection
$conn = new mysqli(
    $servername,
    $username,
    $password,
    $dbname
);

// Check database connection
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Create S3 client using EC2 IAM Role
$s3 = new S3Client([
    'version' => 'latest',
    'region' => $region
]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect user information
    $name = $_POST['name'];
    $age = (int) $_POST['age'];
    $country = $_POST['country'];

    // Insert user information into MariaDB
    $stmt = $conn->prepare(
        "INSERT INTO users (name, age, country) VALUES (?, ?, ?)"
    );

    $stmt->bind_param("sis", $name, $age, $country);

    if ($stmt->execute()) {

        echo "User data successfully stored in database.<br>";

    } else {

        echo "Database insertion failed: " . $stmt->error . "<br>";

    }

    $stmt->close();

    // Handle file upload to S3
    if (isset($_FILES['userfile']) &&
        $_FILES['userfile']['error'] === UPLOAD_ERR_OK) {

        $tempFile = $_FILES['userfile']['tmp_name'];

        $originalName = basename($_FILES['userfile']['name']);

        // Generate a unique S3 object key
        $s3Key = 'uploads/' . bin2hex(random_bytes(8))
                 . '-' . $originalName;

        try {

            $fileStream = fopen($tempFile, 'rb');

            if ($fileStream === false) {
                throw new RuntimeException('Unable to open uploaded file.');
            }

            try {
                $result = $s3->putObject([
                    'Bucket' => $bucket,
                    'Key'    => $s3Key,
                    'Body'   => $fileStream
                ]);
            } finally {
                fclose($fileStream);
            }

            echo "File successfully uploaded to S3.<br>";

            echo "S3 Object Key: " . htmlspecialchars($s3Key) . "<br>";

        } catch (AwsException $e) {

            echo "S3 upload failed: " . htmlspecialchars($e->getAwsErrorMessage() ?? $e->getMessage()) . "<br>";

        } catch (Throwable $e) {

            echo "Upload error: " . htmlspecialchars($e->getMessage()) . "<br>";

        }

    } else {

        echo "File upload failed or no file was selected.<br>";

    }
}

$conn->close();

?>

<!DOCTYPE html>
<html>
<head>
    <title>UDC - User Data Collection</title>
</head>
<body>

    <h2>Enter User Information</h2>

    <form method="POST" enctype="multipart/form-data">

        Name:
        <input type="text" name="name" required>
        <br><br>

        Age:
        <input type="number" name="age" required>
        <br><br>

        Country:
        <input type="text" name="country" required>
        <br><br>

        File Upload:
        <input type="file" name="userfile" required>
        <br><br>

        <input type="submit" value="Submit">

    </form>

</body>
</html>