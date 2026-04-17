<?php
// core/functions.php

/**
 * Mengambil data alat dengan limit untuk efisiensi (Elemen 1.31)
 */
function getDaftarAlat($conn, $limit = 10) {
    $sql = "SELECT a.*, k.nama_kategori 
            FROM alat a 
            JOIN kategori k ON a.id_kategori = k.id_kategori 
            LIMIT $limit";
            
    $result = mysqli_query($conn, $sql);
    $rows = [];
    
    // Memasukkan data ke dalam Array (Elemen 1.19)
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    
    return $rows;
}
?>