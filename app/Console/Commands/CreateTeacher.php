<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CreateTeacher extends Command
{
    protected $signature = 'teacher:create {email} {name} {school} {--nuptk= : Nomor identitas pendidik}';

    protected $description = 'Buat akun guru. Guru mengatur kata sandinya sendiri lewat menu Lupa Kata Sandi.';

    public function handle(): int
    {
        $data = [
            'email' => Str::lower(trim((string) $this->argument('email'))),
            'name' => trim((string) $this->argument('name')),
            'school_origin' => trim((string) $this->argument('school')),
            'nip_nuptk' => trim((string) $this->option('nuptk')) ?: null,
        ];

        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'name' => ['required', 'string', 'max:120'],
            'school_origin' => ['required', 'string', 'max:160'],
            'nip_nuptk' => ['nullable', 'string', 'max:50'],
        ]);

        if ($validator->fails()) {
            collect($validator->errors()->all())->each(fn (string $message) => $this->error($message));

            return self::FAILURE;
        }

        // Kata sandi acak tidak ditampilkan: hanya pemilik email yang bisa menggantinya lewat OTP.
        $teacher = new User($data + [
            'role' => 'teacher',
            'teacher_identifier_type' => $data['nip_nuptk'] ? 'nuptk' : null,
            'password' => Hash::make(Str::random(40)),
        ]);
        $teacher->forceFill(['email_verified_at' => now()])->save();

        $this->info("Akun guru {$teacher->email} dibuat. Minta guru membuka halaman Lupa Kata Sandi untuk mengatur kata sandi.");

        return self::SUCCESS;
    }
}
