<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\RetrySeeder;
use Tests\Fixtures\RollbackSeeder;

class StepTransactionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('rollbacks', static function (Blueprint $table): void {
            $table->string('code')->unique();
        });
    }

    public function test_skip_rolls_back_the_writes_of_the_step(): void
    {
        $this->app->instance(RollbackSeeder::class, new RollbackSeeder());

        $this->app->make(Kernel::class)->call('db:seed', ['--class' => RollbackSeeder::class]);

        static::assertFalse(DB::table('rollbacks')->where('code', 'skipped')->exists());
    }

    public function test_retry_unique_discards_the_writes_of_the_failed_attempt(): void
    {
        $seeder = $this->app->instance(RetrySeeder::class, new RetrySeeder());

        $this->app->make(Kernel::class)->call('db:seed', ['--class' => RetrySeeder::class]);

        static::assertSame(2, $seeder->attempts);
        static::assertSame(1, DB::table('rollbacks')->where('code', 'retried')->count());
    }
}
