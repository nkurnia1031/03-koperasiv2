<?php

declare(strict_types=1);

namespace app\HRD\Modules\Identity\Services;

use PHPMailer\PHPMailer\PHPMailer;

final class EmailPasswordChangeNotifier implements PasswordChangeNotifier
{
    public function notify(string $email, string $name): bool
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;

        $username = (string) ($_SERVER['mail'] ?? '');
        $password = (string) ($_SERVER['mail_pass'] ?? '');
        if ($username === '' || $password === '') return false;

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'mail.koperasi-ppt.com';
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($username, 'HRD Koperasi PPT');
            $mail->addAddress($email, $name);
            $mail->isHTML(true);
            $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
            $mail->Subject = 'Password akun HRD Anda telah diubah';
            $mail->Body = '<p>Halo ' . $safeName . ',</p>'
                . '<p>Password akun HRD Anda baru saja diubah oleh Admin.</p>'
                . '<p>Demi keamanan, silakan masuk menggunakan password terbaru. Jika Anda tidak meminta perubahan ini, segera hubungi Admin HRD.</p>'
                . '<p>Salam,<br>HRD Koperasi PPT</p>';
            $mail->AltBody = 'Password akun HRD Anda baru saja diubah oleh Admin. Jika Anda tidak meminta perubahan ini, segera hubungi Admin HRD.';
            $mail->send();
            return true;
        } catch (\Throwable $exception) {
            error_log('[HRD password notification] ' . $exception->getMessage());
            return false;
        }
    }
}
