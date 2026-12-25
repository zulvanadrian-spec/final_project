<?php

namespace pbo_FP\Core;

use PHPMailer\PHPMailer\PHPMailer;

class Mailer {
    private static function buatMailer() {
        $cfg = require __DIR__ . '/../config/mail.php';

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = $cfg['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['username'];
        $mail->Password   = $cfg['password'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = $cfg['port'];
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($cfg['from'], $cfg['nama']);
        return $mail;
    }

    public static function kabarkanPengajuan($email, $nama, $keputusan, $catatan = null) {
        $mail = self::buatMailer();
        $mail->addAddress($email, $nama);

        $teksCatatan = '';
        if (!empty($catatan)) {
            $label = $keputusan === 'ditolak' ? 'Alasan penolakan' : 'Catatan admin';
            $teksCatatan = "\n\n{$label}:\n{$catatan}";
        }

        if ($keputusan === 'disetujui') {
            $mail->Subject = 'Pengajuan akun rekruter disetujui';
            $mail->Body    = "Halo $nama,\n\nPengajuan akun rekruter kamu sudah disetujui admin. Silakan login untuk mulai menggunakan akunmu.{$teksCatatan}";
        } else {
            $mail->Subject = 'Pengajuan akun rekruter ditolak';
            $mail->Body    = "Halo $nama,\n\nMaaf, pengajuan akun rekruter kamu ditolak oleh admin.{$teksCatatan}";
        }

        $mail->send();
    }

    public static function kirimOtpReset($email, $nama, $otp) {
        $mail = self::buatMailer();
        $mail->addAddress($email, $nama);

        $namaAman = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
        $otpAman  = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

        $mail->isHTML(true);
        $mail->Subject = 'Kode Verifikasi Reset Password - Sylvara';
        $mail->Body    = "
            <div style='font-family: Arial, sans-serif; max-width: 480px; margin: auto; padding: 24px; border: 1px solid #e2e8f0; border-radius: 14px; color: #121a41;'>
                <h2 style='margin-top: 0; color: #121a41;'>Reset Password Sylvara</h2>
                <p>Halo <strong>{$namaAman}</strong>,</p>
                <p>Gunakan kode verifikasi 6 digit berikut untuk mengatur ulang password akun kamu:</p>
                <div style='font-size: 28px; font-weight: bold; letter-spacing: 6px; text-align: center; padding: 14px; background: #FAF8F5; color: #121a41; border-radius: 10px; border: 1.5px dashed #D4AF37; margin: 18px 0;'>
                    {$otpAman}
                </div>
                <p style='font-size: 13px; color: #64748b; margin-bottom: 0;'>Kode ini berlaku selama <strong>10 menit</strong>. Abaikan email ini jika kamu tidak meminta reset password.</p>
            </div>
        ";
        $mail->AltBody = "Halo {$nama},\n\nKode verifikasi reset password akun Sylvara kamu adalah: {$otp}\nKode ini berlaku selama 10 menit. Jangan berikan kode ini kepada siapa pun.";

        $mail->send();
    }

    public static function kabarkanKeputusanEvent($email, $nama, $namaEvent, $keputusan, $catatan = null) {
    $mail = self::buatMailer();
    $mail->addAddress($email, $nama);

    $teksCatatan = '';
    if (!empty($catatan)) {
        $label = strtolower(trim((string) $keputusan)) === 'ditolak' ? 'Alasan penolakan' : 'Catatan rekruter';
        $teksCatatan = "\n\n{$label}:\n{$catatan}";
    }

    $statusNormal = strtolower(trim((string) $keputusan));
    if ($statusNormal === 'disetujui' || $statusNormal === 'diterima') {
        $mail->Subject = "Status Pendaftaran Event: Diterima - {$namaEvent}";
        $mail->Body    = "Halo {$nama},\n\nSelamat! Pendaftaran kamu pada event \"{$namaEvent}\" telah diterima oleh rekruter. Silakan login ke Sylvara untuk melihat detail selanjutnya.{$teksCatatan}";
    } else {
        $mail->Subject = "Status Pendaftaran Event: Ditolak - {$namaEvent}";
        $mail->Body    = "Halo {$nama},\n\nMaaf, pendaftaran kamu pada event \"{$namaEvent}\" belum dapat diterima oleh rekruter.{$teksCatatan}";
    }

    $mail->send();
}
}