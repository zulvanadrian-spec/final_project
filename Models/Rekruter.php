<?php

namespace pbo_FP\Models;

class Rekruter extends User
{
    private $id_rekruter;
    private $program_studi;

    public function __construct($id_user, $nama_user, $email, $password, $id_rekruter, $program_studi = null)
    {
        parent::__construct($id_user, $nama_user, 'rekruter', $email, $password);
        $this->id_rekruter = $id_rekruter;
        $this->program_studi = $program_studi;
    }

    public function getIdRekruter()
    {
        return $this->id_rekruter;
    }

    public function getProgramStudi()
    {
        return $this->program_studi;
    }

    public function getDashboardUrl(): string
    {
        return 'dashboard_rekruter.php';
    }

    public function simpanSession(): void
    {
        $_SESSION['id_user']       = $this->id_user;
        $_SESSION['nama_user']     = $this->nama_user;
        $_SESSION['email']         = $this->email;
        $_SESSION['role']          = 'rekruter';
        $_SESSION['id_rekruter']   = $this->id_rekruter;
        $_SESSION['program_studi'] = $this->program_studi;
    }
}