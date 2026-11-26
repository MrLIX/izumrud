<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create {email?} {--name=}';

    protected $description = 'Создать администратора или сменить пароль существующего';

    public function handle(): int
    {
        $email = $this->argument('email') ?: $this->ask('Email');
        $name = $this->option('name') ?: $this->ask('Имя', 'Owner');
        $password = $this->secret('Пароль (минимум 12 символов)');

        $v = Validator::make(compact('email', 'password'), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12'],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => mb_strtolower($email)], ['name' => $name, 'password' => $password]);
        $this->info("Администратор {$user->email} сохранён.");

        return self::SUCCESS;
    }
}
