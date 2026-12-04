<?php

namespace pbo_FP\Models;
use pbo_FP\Core\Database;

class User {
    protected $id_user;
    protected $nama_user;
    protected $role;
    protected $email;
    protected $password;

    public function __construct($id_user, $nama_user, $role, $email, $password){
        $this->id_user   = $id_user;
        $this->nama_user = $nama_user;
        $this->role      = $role;
        $this->email     = $email;
        $this->password  = $password;
    }

    public function getRole() {
        return $this->role;
    }

    public function login(){
        return "User berhasil melakukan login";
    }

    public function logout(){
        return "User berhasil logout";
    }

    // akses nama_user
    public function getNamaUser() {
        return $this->nama_user;
    }

    // akses email
    public function getEmail() {
        return $this->email;
    }

    public function getIdUser() {
    return $this->id_user;
    }

    // password sengaja TIDAK dikasih getter biasa
    public function verifyPassword($input) {
        return password_verify($input, $this->password);
    }

    public static function autentikasi($email, $password) {
    $db = Database::getConnection();

    $stmt = $db->prepare("SELECT * FROM user WHERE email = ?");
    $stmt->execute([$email]);
    $row = $stmt->fetch(\PDO::FETCH_ASSOC);

    if (!$row) {
        return null;
    }

    $user = new User($row['id_user'], $row['nama_user'], $row['role'], $row['email'], $row['password']);

    return $user->verifyPassword($password) ? $user : null;
    }

    public static function hashPassword($plain) {
        return password_hash($plain, PASSWORD_DEFAULT);
    }

    public static function cariByEmail($email) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM user WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;
    }

    public static function ubahPassword($email, $passwordBaru) {
        $db = Database::getConnection();
        $hash = self::hashPassword($passwordBaru);
        $stmt = $db->prepare("UPDATE user SET password = ? WHERE email = ?");
        return $stmt->execute([$hash, $email]);
    }
}