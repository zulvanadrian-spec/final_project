<?php

namespace pbo_FP\Models;

use pbo_FP\Core\Database;

class Event {
    private $id_event;
    private $id_rekruter;
    private $nama_event;
    private $tanggal_event;
    private $status_event;

    public function __construct($id_event, $id_rekruter, $nama_event, $tanggal_event, $status_event) {
        $this->id_event = $id_event;
        $this->id_rekruter = $id_rekruter;
        $this->nama_event = $nama_event;
        $this->tanggal_event = $tanggal_event;
        $this->status_event = $status_event;
    }

    public function getIdEvent() {
        return $this->id_event;
    }
    public function getIdRekruter() {
        return $this->id_rekruter;
    }
    public function getNamaEvent() {
        return $this->nama_event;
    }
    public function getTanggalEvent() {
        return $this->tanggal_event;
    }
    public function getStatusEvent() {
        return $this->status_event;
    }

    public static function semua() {
        $db = Database::getConnection();
        $stmt = $db->query("SELECT * FROM event ORDER BY tanggal_event ASC");

        $hasil = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $hasil[] = new Event(
                $row['id_event'], $row['id_rekruter'], $row['nama_event'],
                $row['tanggal_event'], $row['status_event']
            );
        }
        return $hasil;
    }

    public static function cari($id_event) {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM event WHERE id_event = ?");
        $stmt->execute([$id_event]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }
        return new Event(
            $row['id_event'], $row['id_rekruter'], $row['nama_event'],
            $row['tanggal_event'], $row['status_event']
        );
    }

    public static function milikRekruter($id_rekruter) {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT * FROM event
             WHERE id_rekruter = ?
             ORDER BY tanggal_event ASC"
        );
        $stmt->execute([$id_rekruter]);

        $hasil = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $hasil[] = new Event(
                $row['id_event'], $row['id_rekruter'], $row['nama_event'],
                $row['tanggal_event'], $row['status_event']
            );
        }
        return $hasil;
    }

    public static function tambahEvent($id_rekruter, $nama_event, $tanggal_event, $status_event) {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "INSERT INTO event (id_rekruter, nama_event, tanggal_event, status_event)
             VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$id_rekruter, $nama_event, $tanggal_event, $status_event]);
        return $stmt->rowCount() > 0;
    }

    public static function milikRekruterIni($id_event, $id_rekruter): bool {
        $db = Database::getConnection();
        $stmt = $db->prepare(
            "SELECT 1 FROM event
             WHERE id_event = ? AND id_rekruter = ?"
        );
        $stmt->execute([$id_event, $id_rekruter]);
        return (bool) $stmt->fetchColumn();
    }

    public static function ubahEvent($id_event, $id_rekruter, $nama_event, $tanggal_event, $status_event) {
        if (!self::milikRekruterIni($id_event, $id_rekruter)) {
            return false;
        }
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE event SET nama_event = ?, tanggal_event = ?, status_event = ? WHERE id_event = ?");
        $stmt->execute([$nama_event, $tanggal_event, $status_event, $id_event]);
        return true;
    }

    public static function hapusEvent($id_event, $id_rekruter): bool {
        if (!self::milikRekruterIni($id_event, $id_rekruter)) {
            return false;
        }

        $db = Database::getConnection();

        // Cegah error Foreign Key jika event sudah memiliki divisi
        $cek = $db->prepare("SELECT COUNT(*) FROM divisi WHERE id_event = ?");
        $cek->execute([$id_event]);
        if ($cek->fetchColumn() > 0) {
            return false;
        }

        $stmt = $db->prepare("DELETE FROM event WHERE id_event = ?");
        return $stmt->execute([$id_event]);
    }
}