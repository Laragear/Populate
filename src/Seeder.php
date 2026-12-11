<?php

namespace Laragear\Populate;

use Illuminate\Database\Seeder as LaravelSeeder;
use function method_exists;

abstract class Seeder extends LaravelSeeder
{
    /**
     * If the seeder should wrap each Seed Step into a database transaction.
     */
    public bool $useTransactions = true;

    /**
     * Skips the current Seed Step, or the whole Seeder if called inside `before()`.
     */
    public function skip(string $reason = ''): never
    {
        throw new Exceptions\SkipSeeding($reason);
    }

    /**
     * Run the database seeds.
     */
    public function __invoke(array $parameters = []): void
    {
        if (method_exists($this, 'run')) {
            parent::__invoke($parameters);

            return;
        }

        // A seeder run by hand may have no container or command set.
        $container = $this->container ?? app();

        $populator = app(Populator::class)
            ->setContainer($container) // We need to set the container separately to mock the service.
            ->setUseTransactions($this->useTransactions || $this->command?->option('continue'));

        $data = app(ContinueData::class);
        $progress = $data->continue;

        ++$populator->depth;

        try {
            $populator->send(new Seeding($container, $this->command, $this, $parameters))->thenReturn();
        } finally {
            // The Seed Step that called this seeder tracks it as a whole, as both are committed or rolled back together.
            $data->continue = $progress;

            // Only the outermost seeder resets the flag, so the next seeding can decide it again.
            if (--$populator->depth === 0) {
                $populator->useTransactions = null;
            }
        }
    }
}
