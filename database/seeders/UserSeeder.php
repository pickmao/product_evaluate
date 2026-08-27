<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 创建管理员
        User::create([
            'name' => '管理员',
            'email' => 'admin@example.com',
            'password' => Hash::make('123456'),
            'email_verified_at' => now(),
        ]);

        // 创建测试用户
        User::create([
            'name' => '测试用户',
            'email' => 'test@example.com',
            'password' => Hash::make('654321'),
            'email_verified_at' => now(),
        ]);
    }
}
