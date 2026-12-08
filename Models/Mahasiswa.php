<?php

namespace pbo_FP\Models;

use pbo_FP\Core\Database;

class Mahasiswa extends User
{
    private $id_mahasiswa;
    private $nim;
    private $no_hp;

    public function __construct($id_user, $nama_user, $email, $password, $id_mahasiswa, $nim, $no_hp = null)
    {
        parent::__construct($id_user, $nama_user, 'mahasiswa', $email, $password);

        $this->id_mahasiswa = $id_mahasiswa;
        $this->nim = $nim;
        $this->no_hp = $no_hp;
    }

    public function getNim()
    {
        return $this->nim;
    }

    public function getIdMahasiswa()
    {
        return $this->id_mahasiswa;
    }

    public function getNoHp()
    {
        return $this->no_hp;
    }

    public function getDashboardUrl(): string
    {
        return 'dashboard_mahasiswa.php';
    }

    public function simpanSession(): void
    {
        $_SESSION['id_user']      = $this->id_user;
        $_SESSION['nama_user']    = $this->nama_user;
        $_SESSION['email']        = $this->email;
        $_SESSION['role']         = 'mahasiswa';
        $_SESSION['id_mahasiswa'] = $this->id_mahasiswa;
        $_SESSION['nim']          = $this->nim ?? null;
    }

    public static function cari($keyword)
    {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT u.nama_user, u.email, m.nim, m.no_hp 
             FROM mahasiswa m 
             JOIN user u ON m.id_user = u.id_user 
             WHERE u.nama_user LIKE ? OR m.nim LIKE ?"
        );
        $stmt->execute(["%$keyword%", "%$keyword%"]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }
}