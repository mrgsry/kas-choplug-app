<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserLevel;
use Illuminate\Database\Seeder;

class UserLevelSeeder extends Seeder
{
    public function run(): void
    {
        $administrator = UserLevel::administrator();

        User::query()
            ->whereNull('user_level_id')
            ->update(['user_level_id' => $administrator->getKey()]);
    }
}
