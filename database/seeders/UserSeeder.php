<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo accounts (all share the same demo password, see README). */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('DEMO_PASSWORD', 'Password123!');

        $accounts = [
            ['Ayu Administrator', 'admin@cargotrace.test', Role::Admin, 'CargoTrace HQ'],
            ['Dimas Operator', 'operator1@cargotrace.test', Role::Operator, 'CargoTrace Ops Jakarta'],
            ['Sari Operator', 'operator2@cargotrace.test', Role::Operator, 'CargoTrace Ops Singapore'],
            ['PT Sinar Elektronik', 'customer1@cargotrace.test', Role::Customer, 'PT Sinar Elektronik'],
            ['Nordic Retail BV', 'customer2@cargotrace.test', Role::Customer, 'Nordic Retail BV'],
            ['Aussie Fresh Pty', 'customer3@cargotrace.test', Role::Customer, 'Aussie Fresh Pty'],
        ];

        foreach ($accounts as [$name, $email, $role, $company]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->fill(['name' => $name, 'company' => $company, 'password' => $password]);
            $user->role = $role;
            $user->is_active = true;
            $user->email_verified_at = now();
            $user->save();
        }
    }
}
