<?php
include 'web/conectarbanco.php';

$conn = new mysqli($config['db_host'], $config['db_user'], $config['db_pass'], $config['db_name']);

if ($conn->connect_error) {
    die("Erro na conexão: " . $conn->connect_error);
}

// Add user_provider_id column to checkout_build
$sql = "ALTER TABLE checkout_build ADD COLUMN user_provider_id INT DEFAULT NULL;";

if ($conn->query($sql) === TRUE) {
    echo "Coluna user_provider_id adicionada com sucesso!";
}
else {
    // Check if column already exists to avoid error
    if (strpos($conn->error, 'Duplicate column name') !== false) {
        echo "A coluna user_provider_id já existe.";
    }
    else {
        echo "Erro ao adicionar coluna: " . $conn->error;
    }
}

$conn->close();
?>
