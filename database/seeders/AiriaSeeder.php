<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AiriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::forceCreate(['name' => 'Pengurus RT', 'email' => 'admin@airia.test',  'password' => Hash::make('password'), 'role' => 'admin']);
        User::forceCreate(['name' => 'Kurir Satu',  'email' => 'kurir1@airia.test', 'password' => Hash::make('password'), 'role' => 'kurir']);
        User::forceCreate(['name' => 'Warga Satu',  'email' => 'warga1@airia.test', 'password' => Hash::make('password'), 'role' => 'warga']);
    }
}