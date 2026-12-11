<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class GlobalCustomerRegistration
{
    public function register(array $attributes): User
    {
        $attributes['email'] = mb_strtolower(trim($attributes['email']));
        $attributes['password'] = Hash::make($attributes['password']);
        if (mb_strlen($attributes['name']) > 191 || strlen($attributes['email']) > 191) {
            throw ValidationException::withMessages(['email' => 'Nama dan email maksimal 191 karakter.']);
        }

        try {
            return DB::connection('jomoto_global')->transaction(function () use ($attributes) {
                $id = GlobalUserProvider::accounts()->insertGetId([
                    'name' => $attributes['name'],
                    'email' => $attributes['email'],
                    'password_hash' => $attributes['password'],
                    'bengkel_role' => 'customer',
                ]);

                return DB::transaction(function () use ($attributes, $id) {
                    $user = User::create($attributes);
                    GlobalUserProvider::accounts()->where('id', $id)->update(['bengkel_user_id' => $user->id]);

                    return $user;
                });
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Akun sudah terdaftar di JOMOTO GLOBAL.']);
        }
    }
}
