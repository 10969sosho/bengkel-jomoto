<?php

namespace App\Console\Commands;

use App\Auth\GlobalUserProvider;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportGlobalAccounts extends Command
{
    protected $signature = 'jomoto:import-accounts {--apply : Write links to JOMOTO GLOBAL}';

    protected $description = 'Check or import local accounts while preserving their local IDs';

    private const APP = 'bengkel';

    public function handle(): int
    {
        $key = self::APP.'_user_id';
        $roleKey = self::APP.'_role';
        $apply = $this->option('apply');
        $counts = ['new' => 0, 'linked' => 0, 'unchanged' => 0, 'conflict' => 0];

        foreach (User::query()->lazyById(500) as $user) {
            $result = DB::connection('jomoto_global')->transaction(function () use ($user, $key, $roleKey, $apply) {
                $accounts = GlobalUserProvider::accounts();
                if ((clone $accounts)->where($key, $user->id)->exists()) {
                    return 'unchanged';
                }

                $email = Str::lower(trim($user->email));
                $role = self::APP === 'center' ? ($user->isAdmin() ? 'admin' : 'customer') : $user->role;
                if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191 ||
                    ! in_array($role, ['admin', 'customer', 'sa', 'teknisi'], true)) {
                    return 'conflict';
                }

                $existing = (clone $accounts)->where('email', $email)->lockForUpdate()->first();
                if ($existing) {
                    if (self::APP !== 'bengkel' || $role !== 'customer' || $existing->center_role !== 'customer' ||
                        $existing->bengkel_user_id || ! $existing->center_user_id ||
                        (string) $existing->center_user_id !== (string) $user->ecommerce_user_id) {
                        return 'conflict';
                    }

                    if ($apply) {
                        $accounts->where('id', $existing->id)->update([$key => $user->id, $roleKey => $role]);
                    }

                    return 'linked';
                }

                if ($apply) {
                    $accounts->insert([
                        'name' => Str::limit($user->name, 191, ''),
                        'email' => $email,
                        'password_hash' => $user->getRawOriginal('password'),
                        $key => $user->id,
                        $roleKey => $role,
                    ]);
                }

                return 'new';
            });

            $counts[$result]++;
            if ($result === 'conflict') {
                $this->warn("Account ID {$user->id} needs an explicit mapping.");
            }
        }

        $this->table(array_keys($counts), [array_values($counts)]);

        return $counts['conflict'] ? self::FAILURE : self::SUCCESS;
    }
}
