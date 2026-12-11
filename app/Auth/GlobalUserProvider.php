<?php

namespace App\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use stdClass;

class GlobalUserProvider extends EloquentUserProvider
{
    private const APP = 'bengkel';

    public static function accounts()
    {
        return DB::connection('jomoto_global')->table('global_accounts');
    }

    private static function localKey(): string
    {
        return self::APP.'_user_id';
    }

    private function allowedRole(?stdClass $account): ?string
    {
        if (! $account || ! $account->active) {
            return null;
        }

        return self::APP === 'center'
            ? $account->center_role
            : ($account->bengkel_role ?? ($account->center_role === 'customer' ? 'customer' : null));
    }

    public function retrieveById($identifier)
    {
        $user = parent::retrieveById($identifier);
        $account = self::accounts()->where(self::localKey(), $identifier)->first();

        return $user && $this->allowedRole($account) ? $this->applyRole($user, $account) : null;
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        $user = parent::retrieveByToken($identifier, $token);

        return $user ? $this->retrieveById($identifier) : null;
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        $identifier = Str::lower(trim((string) ($credentials['email'] ?? '')));
        $password = $credentials['password'] ?? null;

        if ($identifier === '' || ! is_string($password) || strlen($password) > 1024) {
            return null;
        }

        $column = str_contains($identifier, '@') ? 'email' : 'username';
        $account = self::accounts()->where($column, $identifier)->first();

        if (! $this->allowedRole($account) || ! password_verify($password, $account->password_hash)) {
            return null;
        }

        $key = self::localKey();
        if ($account->{$key}) {
            return $this->retrieveById($account->{$key});
        }

        return DB::connection('jomoto_global')->transaction(function () use ($account, $key) {
            $current = self::accounts()->where('id', $account->id)->lockForUpdate()->first();
            $role = $this->allowedRole($current);
            if (! $role || $current->password_hash !== $account->password_hash) {
                return null;
            }
            if ($current->{$key}) {
                return $this->retrieveById($current->{$key});
            }

            return DB::transaction(function () use ($current, $key, $role) {
                // Existing users must be explicitly linked by the import command.
                if (User::query()->where('email', $current->email)->exists()) {
                    return null;
                }

                $attributes = [
                    'name' => $current->name,
                    'email' => $current->email,
                    'role' => self::APP === 'center' && $role === 'customer' ? 'buyer' : $role,
                    'password' => Hash::make(Str::random(64)),
                ];
                if (self::APP === 'bengkel' && $current->center_user_id && $role === 'customer') {
                    $attributes['ecommerce_user_id'] = $current->center_user_id;
                }

                $user = User::create($attributes);
                self::accounts()->where('id', $current->id)->update([$key => $user->getKey()]);

                return $this->applyRole($user, $current);
            });
        });
    }

    public function validateCredentials(Authenticatable $user, #[\SensitiveParameter] array $credentials)
    {
        $account = self::accounts()->where(self::localKey(), $user->getAuthIdentifier())->first();

        return $this->allowedRole($account) && password_verify($credentials['password'], $account->password_hash);
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false)
    {
        // The central hash is authoritative and may be shared with the other app.
    }

    private function applyRole(User $user, stdClass $account): User
    {
        $role = $this->allowedRole($account);
        if ($user->email !== $account->email && ! User::query()->where('email', $account->email)->exists()) {
            $user->email = $account->email;
        }
        $user->name = $account->name;
        if (self::APP === 'center' && $role === 'customer') {
            $user->forceFill(['role' => 'buyer', 'role_id' => null]);
        } else {
            $user->forceFill(['role' => $role]);
        }

        if ($user->isDirty()) {
            $user->saveQuietly();
        }
        $user->globalPasswordHash = $account->password_hash;

        return $user;
    }
}
