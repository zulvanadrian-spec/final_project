<?php

namespace pbo_FP\Core;

class Database {
    private static $instance = null;

    public static function getConnection() {
        if (self::$instance === null) {
            try {
                self::$instance = new \PDO(
                    "mysql:host=localhost;dbname=db_projek_akhir;charset=utf8mb4",
                    "root",
                    "",
                    [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]
                );
            } catch (\PDOException $e) {
                die("Koneksi ke database gagal. Silakan coba beberapa saat lagi.");
            }
        }
        return self::$instance;
    }
}