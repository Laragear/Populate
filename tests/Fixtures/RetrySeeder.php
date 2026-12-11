<?php

namespace Tests\Fixtures;

use Illuminate\Support\Facades\DB;
use Laragear\Populate\Seeder;

class RetrySeeder extends Seeder
{
    public int $attempts = 0;

    public function seedRetries(): void
    {
        ++$this->attempts;

        DB::table('rollbacks')->insert(['code' => 'retried']);

        if ($this->attempts === 1) {
            DB::table('rollbacks')->insert(['code' => 'retried']);
        }
    }
}
