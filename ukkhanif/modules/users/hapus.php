<?php
session_start();
require '../../config/database.php';

if ($_SESSION['role'] === 'admin') {
    $id = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Menerapkan penghapusan data
    $sql = "DELETE FROM users WHERE id_user = '$id'";
    
    if (mysqli_query($conn, $sql)) {
        header("Location: index.php?status=deleted");
    } else {
        echo "Gagal menghapus: " . mysqli_error($conn);
    }
}
?>