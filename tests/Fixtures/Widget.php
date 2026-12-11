<?php

namespace Tests\Fixtures;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Widget extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $guarded = [];

    protected static function newFactory(): Factory
    {
        return new class extends Factory {
            protected $model = Widget::class;

            public function definition(): array
            {
                return ['name' => 'widget'];
            }
        };
    }
}
