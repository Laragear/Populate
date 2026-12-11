<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Factories\Factory;
use Laragear\Populate\Seeder;

class WidgetSeeder extends Seeder
{
    public function seedOne(): Factory
    {
        return Widget::factory();
    }
}
