<?php

namespace pbo_FP\Models;

use pbo_FP\Core\Database;

abstract class User
{
    protected $id_user;
    protected $nama_user;
    protected $role;
    protected $email;
    protected $password;

    public function __construct($id_user, $nama_user, $role, $email, $password)
    {
        $this->id_user   = $id_user;
        $this->nama_user = $nama_user;
        $this->role      = $role;
        $this->email     = $email;
        $this->password  = $password;
    }

    public function getRole()
    {
        return $this->role;
    }

    public function login()
    {
        return "User berhasil melakukan login";
    }

    public function logout()
    {
        return "User berhasil logout";
    }

    public function getNamaUser()
    {
        return $this->nama_user;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function getIdUser()
    {
        return $this->id_user;
    }

    public function verifyPassword($input)
    {
        return password_verify($input, $this->password);
    }

    // Method Polimorfik: wajib di-override oleh Admin, Mahasiswa, dan Rekruter
    abstract public function getDashboardUrl(): string;
    abstract public function simpanSession(): void;

    // Mengembalikan objek turunan User (Admin / Mahasiswa / Rekruter) secara polimorfik
    public static function autentikasi($email, $password): ?User
    {
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT * FROM user WHERE email = ?");
        $stmt->execute([$email]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row || !password_verify($password, $row['password'])) {
            return null;
        }

        if ($row['role'] === 'admin') {
            $stmtDetail = $db->prepare("SELECT id_admin FROM admin WHERE id_user = ?");
            $stmtDetail->execute([$row['id_user']]);
            $detail = $stmtDetail->fetch(\PDO::FETCH_ASSOC);

            return $detail
                ? new Admin($row['id_user'], $row['nama_user'], $row['email'], $row['password'], $detail['id_admin'])
                : null;
        }

        if ($row['role'] === 'mahasiswa') {
            $stmtDetail = $db->prepare("SELECT id_mahasiswa, nim, no_hp FROM mahasiswa WHERE id_user = ?");
            $stmtDetail->execute([$row['id_user']]);
            $detail = $stmtDetail->fetch(\PDO::FETCH_ASSOC);

            return $detail
                ? new Mahasiswa($row['id_user'], $row['nama_user'], $row['email'], $row['password'], $detail['id_mahasiswa'], $detail['nim'], $detail['no_hp'])
                : null;
        }

        if ($row['role'] === 'rekruter') {
            $stmtDetail = $db->prepare("SELECT id_rekruter, program_studi FROM rekruter WHERE id_user = ?");
            $stmtDetail->execute([$row['id_user']]);
            $detail = $stmtDetail->fetch(\PDO::FETCH_ASSOC);

            // Jika belum ada di tabel rekruter (masih menunggu ACC admin), return null
            return $detail
                ? new Rekruter($row['id_user'], $row['nama_user'], $row['email'], $row['password'], $detail['id_rekruter'], $detail['program_studi'])
                : null;
        }

        return null;
    }

    public static function hashPassword($plain)
    {
        return password_hash($plain, PASSWORD_DEFAULT);
    }

    public static function cariByEmail($email)
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM user WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public static function ubahPassword($email, $passwordBaru)
    {
        $db = Database::getConnection();
        $hash = self::hashPassword($passwordBaru);
        $stmt = $db->prepare("UPDATE user SET password = ? WHERE email = ?");
        return $stmt->execute([$hash, $email]);
    }
}