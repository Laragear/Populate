<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\Fixtures\Widget;
use Tests\Fixtures\WidgetSeeder;

class FactoryCountTest extends TestCase
{
    public function test_factory_without_count_reports_one_not_the_table_total(): void
    {
        Schema::create('widgets', static function (Blueprint $table): void {
            $table->id();
            $table->string('name');
        });

        Widget::factory()->count(5)->create();

        $kernel = $this->app->make(Kernel::class);
        $kernel->call('db:seed', ['--class' => WidgetSeeder::class]);

        static::assertStringContainsString('(1)', $kernel->output());
        static::assertStringNotContainsString('(6)', $kernel->output());
    }
}
