<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Note;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create test account
        $user = User::firstOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Demo User',
                'password' => 'Demo@12345',
            ]
        );

        // Create test note
        Note::firstOrCreate(
            [
                'user_id' => $user->id,
                'title' => 'Welcome to Notes',
            ],
            [
                'content' => 'This is my first note.',
            ]
        );

        Note::firstOrCreate(
            [
                'user_id' => $user->id,
                'title' => 'Docker Project',
            ],
            [
                'content' => 'Testing the Notes Management System.',
            ]
        );
    }
}