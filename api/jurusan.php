<?php
header("Content-Type: application/json");
require_once "../config.php";
require_once "../helpers/response.php";

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $id = (int) ($_GET['id'] ?? 0);
            $q = "SELECT j.id, j.kode_jurusan, j.nama_jurusan, j.fakultas FROM jurusan j WHERE id = ?";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);
            
            if (!$r) sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            $data = mysqli_fetch_assoc($r);
            if (!$data) sendResponse(false, "jurusan tidak ditemukan", null, 404);
            
            sendResponse(true, "berhasil", $data, 200);
        }

        if (isset($_GET['search'])) {
            $search = '%' . $_GET['search'] . '%';
            $q = "SELECT j.id, j.kode_jurusan, j.nama_jurusan, j.fakultas FROM jurusan j 
                  WHERE j.kode_jurusan LIKE ? OR j.nama_jurusan LIKE ? OR j.fakultas LIKE ? 
                  ORDER BY j.id DESC";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, 'sss', $search, $search, $search);
            mysqli_stmt_execute($stmt);
            $r = mysqli_stmt_get_result($stmt);
            
            if (!$r) sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
            $data = [];
            while ($row = mysqli_fetch_assoc($r)) $data[] = $row;
            
            sendResponse(true, "berhasil", $data, 200);
        }
    case 'POST':
        $input = json_decode(file_get_contents("php://input"), true);
        if (
            !$input ||
            !isset($input['kode_jurusan']) || trim($input['kode_jurusan']) === '' ||
            !isset($input['nama_jurusan']) || trim($input['nama_jurusan']) === '' ||
            !isset($input['fakultas']) || trim($input['fakultas']) === ''
        ) {
            sendResponse(false, "field kode_jurusan, nama_jurusan, dan fakultas tidak boleh kosong", null, 400);
        }

        $kode_jurusan = trim($input['kode_jurusan']);
        $nama_jurusan = trim($input['nama_jurusan']);
        $fakultas = trim($input['fakultas']);

        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE kode_jurusan = ?");
        mysqli_stmt_bind_param($stmt, "s", $kode_jurusan);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            sendResponse(false, "kode jurusan sudah terdaftar", null, 409);
        }

        if (isset($input['id']) && $input['id'] !== '') {
            $id = (int) $input['id'];
            $q = "INSERT INTO jurusan (id, kode_jurusan, nama_jurusan, fakultas) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, "isss", $id, $kode_jurusan, $nama_jurusan, $fakultas);
            $inserted_id = $id;
        } else {
            $q = "INSERT INTO jurusan (kode_jurusan, nama_jurusan, fakultas) VALUES (?, ?, ?)";
            $stmt = mysqli_prepare($koneksi, $q);
            mysqli_stmt_bind_param($stmt, "sss", $kode_jurusan, $nama_jurusan, $fakultas);
            $inserted_id = null;
        }

        if (mysqli_stmt_execute($stmt)) {
            $final_id = $inserted_id ?? mysqli_insert_id($koneksi);
            sendResponse(true, "data tersimpan", ['id' => $final_id], 201);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;

case 'PUT':
    if (!isset($_GET['id'])) {
        sendResponse(false, "id wajib diisi di url", null, 400);
    }

    $input = json_decode(file_get_contents("php://input"), true);
    if (
        !$input || 
        empty(trim($input['kode_jurusan'] ?? '')) || 
        empty(trim($input['nama_jurusan'] ?? '')) || 
        empty(trim($input['fakultas'] ?? ''))
    ) {
        sendResponse(false, "field kode_jurusan, nama_jurusan, dan fakultas tidak boleh kosong", null, 400);
    }

    $id = (int) $_GET['id'];
    $kode_jurusan = trim($input['kode_jurusan']);
    $nama_jurusan = trim($input['nama_jurusan']);
    $fakultas = trim($input['fakultas']);

    // Perbaikan: gunakan "jurusan j" atau langsung "jurusan"
    $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
        sendResponse(false, "jurusan tidak ditemukan", null, 404);
    }

    $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE kode_jurusan = ? AND id != ?");
    mysqli_stmt_bind_param($stmt, "si", $kode_jurusan, $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
        sendResponse(false, "kode jurusan sudah terdaftar", null, 409);
    }

    $q = "UPDATE jurusan SET kode_jurusan = ?, nama_jurusan = ?, fakultas = ? WHERE id = ?";
    $stmt = mysqli_prepare($koneksi, $q);
    mysqli_stmt_bind_param($stmt, "sssi", $kode_jurusan, $nama_jurusan, $fakultas, $id);

    if (mysqli_stmt_execute($stmt)) {
        sendResponse(true, "data berhasil diperbaharui", ["id" => $id], 200);
    } else {
        sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
    }
    break;

    case 'DELETE':
        if (!isset($_GET['id'])) {
            sendResponse(false, "id wajib diisi di url", null, 400);
        }
        $id = (int) $_GET['id'];

        $stmt = mysqli_prepare($koneksi, "SELECT id FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) == 0) {
            sendResponse(false, "jurusan tidak ditemukan", null, 404);
        }

        $stmt = mysqli_prepare($koneksi, "SELECT jurusan_id FROM mahasiswa WHERE jurusan_id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0) {
            sendResponse(false, "jurusan tidak dapat dihapus karena masih memiliki data mahasiswa", null, 409);
        }

        $stmt = mysqli_prepare($koneksi, "DELETE FROM jurusan WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        if (mysqli_stmt_execute($stmt)) {
            sendResponse(true, "data berhasil dihapus", ["id" => $id], 200);
        } else {
            sendResponse(false, "query gagal: " . mysqli_error($koneksi), null, 500);
        }
        break;


    default:
        sendResponse(false, "method not allowed", null, 405);
}
?>
