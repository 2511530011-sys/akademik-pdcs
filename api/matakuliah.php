<?php

require_once "../config.php";
require_once "../helpers/response.php";

$q = "SELECT mk.id, mk.nama_mk, mk.sks, mk.semester, j.nama_jurusan AS jurusan FROM matakuliah mk LEFT JOIN jurusan j ON mk.jurusan_id = j.id ORDER BY mk.id DESC";

$r = mysqli_query($koneksi, $q);

if(!$r) {
    sendResponse(false, "query gagal: " . mysqli_error($koneksi), nul, 500);
}

$data = [];
while ($row = mysqli_fetch_assoc($r)) {
    $data[] = $row;
}

sendResponse(true, "berhasil", $data, 200);