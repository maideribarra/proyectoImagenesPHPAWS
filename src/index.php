<?php
require 'db.php';
require 'vendor/autoload.php';

use Aws\S3\S3Client;

// =====================
// SUBIDA DE IMAGEN
// =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['imagen'])) {

    $file = $_FILES['imagen'];

    if ($file['error'] === 0) {

        $s3 = new S3Client([
            'version' => 'latest',
            'region'  => getenv('AWS_REGION') ?: 'us-east-1',
            'credentials' => [
                'key'    => getenv('AWS_ACCESS_KEY'),
                'secret' => getenv('AWS_SECRET_KEY'),
                'token'  => getenv('AWS_SESSION_TOKEN') ?: null,
            ],
        ]);

        $bucket = getenv('AWS_BUCKET');

        $key = 'uploads/' . uniqid() . '_' . basename($file['name']);

        try {

            // Subir a S3
            $result = $s3->putObject([
                'Bucket' => $bucket,
                'Key'    => $key,
                'SourceFile' => $file['tmp_name'],
                'ContentType' => $file['type']
            ]);

            $url = $result['ObjectURL'];

            // Guardar en MySQL
            $stmt = $conn->prepare("INSERT INTO imagenes (url) VALUES (?)");
            $stmt->bind_param("s", $url);
            $stmt->execute();

        } catch (Exception $e) {
            echo "Error: " . $e->getMessage();
        }
    }
}

// =====================
// OBTENER IMÁGENES
// =====================
$result = $conn->query("SELECT * FROM imagenes ORDER BY id DESC");

?>

<!DOCTYPE html>
<html>
<head>
    <title>Subida de imágenes S3</title>
</head>
<body>

<h2>Subir imagen</h2>

<form method="POST" enctype="multipart/form-data">
    <input type="file" name="imagen" required>
    <button type="submit">Subir</button>
</form>

<hr>

<h2>Galería</h2>

<?php while ($row = $result->fetch_assoc()): ?>
    <div style="margin-bottom:20px;">
        <img src="<?= $row['url'] ?>" width="250">
        <p><?= $row['url'] ?></p>
    </div>
<?php endwhile; ?>

</body>
</html>