<?php

namespace Tests\Fixtures;

use Exception;
use Laragear\Populate\Seeder;

class ParentSeeder extends Seeder
{
    public function seedChild(): void
    {
        $this->call(ChildSeeder::class);
    }

    public function seedFails(): void
    {
        throw new Exception('has failed');
    }
}
