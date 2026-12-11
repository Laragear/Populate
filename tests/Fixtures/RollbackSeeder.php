<?php

namespace Tests\Fixtures;

use Illuminate\Support\Facades\DB;
use Laragear\Populate\Seeder;

class RollbackSeeder extends Seeder
{
    public function seedSkips(): void
    {
        DB::table('rollbacks')->insert(['code' => 'skipped']);

        $this->skip();
    }
}
