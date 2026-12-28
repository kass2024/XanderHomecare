<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('care:admin {email} {--stdin}', function (): int {
    $email = strtolower(trim((string) $this->argument('email')));
    $password = $this->option('stdin') ? rtrim(fgets(STDIN) ?: '', "\r\n") : $this->secret('Administrator password');
    $validator = Validator::make(compact('email', 'password'), [
        'email' => ['required', 'email:rfc', 'max:254'],
        'password' => ['required', 'string', 'min:8', 'max:72', 'regex:/\A[\x20-\x7E]+\z/'],
    ]);

    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    User::updateOrCreate(['email' => $email], [
        'name' => 'Xander Care Administrator',
        'password' => $password,
        'is_admin' => true,
    ]);

    $this->info('Administrator saved.');

    return 0;
})->purpose('Create or reset an administrator account');
