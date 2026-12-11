<?php

namespace Tests\Fixtures;

use Illuminate\Support\Facades\DB;
use Laragear\Populate\Seeder;

class NoTransactionSeeder extends Seeder
{
    public bool $useTransactions = false;

    public ?int $level = null;

    public function seed(): void
    {
        $this->level = DB::transactionLevel();
    }
}
