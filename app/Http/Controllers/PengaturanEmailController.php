<?php

namespace App\Http\Controllers;

use App\Models\Pengaturan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class PengaturanEmailController extends Controller
{
    public function index()
    {
        $tenant = app('tenant');
        
        // Ambil data dari DB
        $dbConfig = \App\Models\Pengaturan::getMailConfig($tenant->id);

        // Default values (dari .env) jika DB kosong
        $defaults = [
            'mail_mailer'        => config('mail.default', 'smtp'),
            'mail_host'          => config('mail.mailers.smtp.host', 'smtp.gmail.com'),
            'mail_port'          => config('mail.mailers.smtp.port', 587),
            'mail_username'      => config('mail.mailers.smtp.username', ''),
            'mail_password'      => config('mail.mailers.smtp.password', ''),
            'mail_encryption'    => config('mail.mailers.smtp.encryption', 'tls'),
            'mail_from_address'  => config('mail.from.address', 'noreply@pemda.go.id'),
            'mail_from_name'     => config('mail.from.name', 'AYO Notification'),
        ];

        // Gabungkan: DB menang jika ada, fallback ke default
        $config = [];
        foreach ($defaults as $key => $defaultValue) {
            $config[$key] = $dbConfig[$key] ?? $defaultValue;
        }

        return view('operator.bappeda.setting.email', compact('config'));
    }

    public function update(Request $request)
    {
        $tenant = app('tenant');

        $validated = $request->validate([
            'mail_mailer' => 'required|in:smtp,sendmail,log',
            'mail_host' => 'required_if:mail_mailer,smtp|nullable|string|max:255',
            'mail_port' => 'required_if:mail_mailer,smtp|nullable|integer|min:1|max:65535',
            'mail_username' => 'nullable|string|max:255',
            'mail_password' => 'nullable|string|max:255',
            'mail_encryption' => 'nullable|in:tls,ssl,',
            'mail_from_address' => 'required|email|max:255',
            'mail_from_name' => 'required|string|max:255',
        ]);

        try {
            foreach ($validated as $key => $value) {
                // Jangan override password jika kosong (agar tidak hilang saat form disimpan tanpa ganti password)
                if ($key === 'mail_password' && empty($value)) continue;
                Pengaturan::set($tenant->id, $key, $value);
            }

            return back()->with('sukses', 'Pengaturan Email berhasil diperbarui.');
        } catch (\Throwable $e) {
            Log::error('Gagal simpan setting email: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function testConnection(Request $request)
    {
        $tenant = app('tenant');
        $emailTo = $request->input('test_email');

        if (!filter_var($emailTo, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'Email tujuan test tidak valid.');
        }

        try {
            // Muat config baru dari database
            $config = Pengaturan::getMailConfig($tenant->id);
            if (!empty($config['mail_host'])) {
                config([
                    'mail.default' => $config['mail_mailer'] ?? 'smtp',
                    'mail.mailers.smtp.host' => $config['mail_host'],
                    'mail.mailers.smtp.port' => (int) $config['mail_port'],
                    'mail.mailers.smtp.username' => $config['mail_username'],
                    'mail.mailers.smtp.password' => $config['mail_password'],
                    'mail.mailers.smtp.encryption' => $config['mail_encryption'],
                    'mail.from.address' => $config['mail_from_address'],
                    'mail.from.name' => $config['mail_from_name'],
                ]);
            }

            Mail::raw('Test koneksi SMTP dari AYO berhasil. Konfigurasi Anda valid.', function($msg) use ($emailTo) {
                $msg->to($emailTo)->subject('Test Koneksi SMTP AYO');
            });

            return back()->with('sukses', 'Test berhasil! Email terkirim ke ' . $emailTo . '.');
        } catch (\Throwable $e) {
            Log::error('Test SMTP gagal: ' . $e->getMessage());
            return back()->with('error', 'Gagal kirim test email: ' . $e->getMessage());
        }
    }
}