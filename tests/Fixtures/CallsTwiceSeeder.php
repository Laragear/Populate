<?php

namespace Tests\Fixtures;

use Laragear\Populate\Seeder;

class CallsTwiceSeeder extends Seeder
{
    public string $child = VariedSeeder::class;

    public function seedFirst(): void
    {
        $this->call($this->child);
    }

    public function seedSecond(): void
    {
        $this->call($this->child);
    }
}
