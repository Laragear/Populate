<?php

namespace Tests;

use Exception;
use Illuminate\Contracts\Console\Kernel;
use Laragear\Populate\Populator;
use Tests\Fixtures\CallsTwiceSeeder;
use Tests\Fixtures\NoTransactionSeeder;
use Tests\Fixtures\ParentSeeder;
use Tests\Fixtures\VariedSeeder;
use Tests\Fixtures\VariedSeederWithError;

class ContinueStateTest extends TestCase
{
    protected function continueFile(string $class): string
    {
        return $this->app->storagePath('framework/seeding/'.str_replace('\\', '_', $class).'.json');
    }

    protected function tearDown(): void
    {
        @unlink($this->continueFile(VariedSeeder::class));
        @unlink($this->continueFile(ParentSeeder::class));
        @unlink($this->continueFile(CallsTwiceSeeder::class));

        parent::tearDown();
    }

    public function test_continue_option_loads_the_file_saved_by_a_previous_run(): void
    {
        $seeder = $this->app->instance(VariedSeeder::class, new VariedSeeder());

        $this->app->make('files')->ensureDirectoryExists(dirname($this->continueFile(VariedSeeder::class)));
        file_put_contents($this->continueFile(VariedSeeder::class), json_encode([
            VariedSeeder::class => ['seedSecond' => true],
        ]));

        $this->app->make(Kernel::class)->call('db:seed', ['--continue' => true, '--class' => VariedSeeder::class]);

        static::assertSame([
            VariedSeeder::class.'::seed',
            VariedSeeder::class.'::withAttribute',
        ], $seeder->ran);
    }

    public function test_nested_seeder_does_not_wipe_the_progress_of_the_parent(): void
    {
        try {
            $this->app->make(Kernel::class)->call('db:seed', ['--class' => ParentSeeder::class]);
            static::fail('The seeding should have failed.');
        } catch (Exception $e) {
            static::assertSame('has failed', $e->getMessage());
        }

        static::assertEquals(
            [ParentSeeder::class => ['seedChild' => true]],
            json_decode(file_get_contents($this->continueFile(ParentSeeder::class)), true),
        );
    }

    public function test_nested_seeder_runs_every_time_it_is_called(): void
    {
        $child = $this->app->instance(VariedSeeder::class, new VariedSeeder());

        $this->app->make(Kernel::class)->call('db:seed', ['--class' => CallsTwiceSeeder::class]);

        static::assertCount(6, $child->ran);
    }

    public function test_resuming_runs_again_the_nested_steps_that_were_rolled_back(): void
    {
        $child = $this->app->instance(VariedSeederWithError::class, new VariedSeederWithError());
        $this->app->instance(CallsTwiceSeeder::class, new CallsTwiceSeeder())->child = VariedSeederWithError::class;

        foreach ([1, 2] as $attempt) {
            $this->assertThrows(fn () => $this->app->make(Kernel::class)->call('db:seed', [
                '--continue' => true, '--class' => CallsTwiceSeeder::class,
            ]), Exception::class, 'has failed');
        }

        static::assertSame([
            VariedSeederWithError::class.'::seedFirst',
            VariedSeederWithError::class.'::seedFirst',
        ], $child->ran);
    }

    public function test_transactions_flag_does_not_leak_to_the_next_seeding(): void
    {
        $this->app->make(Kernel::class)->call('db:seed', ['--class' => VariedSeeder::class]);

        static::assertNull($this->app->make(Populator::class)->useTransactions);

        $seeder = $this->app->instance(NoTransactionSeeder::class, new NoTransactionSeeder());

        $this->app->make(Kernel::class)->call('db:seed', ['--class' => NoTransactionSeeder::class]);

        static::assertSame(0, $seeder->level);
    }
}
