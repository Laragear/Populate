<?php

namespace Laragear\Populate\Pipes;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Laragear\Populate\ContinueData;
use Laragear\Populate\Populator;
use Laragear\Populate\Seeding;

/**
 * @internal
 */
class RemoveContinueDataAndFile
{
    /**
     * Create a new May Load Previous Seeding instance.
     */
    public function __construct(
        protected Filesystem $files,
        protected ContinueData $data,
        protected Populator $populator,
    ) {
        //
    }

    /**
     * Handle the incoming seeding.
     */
    public function handle(Seeding $seeding, Closure $next): mixed
    {
        // A seeder called from another seeder must leave the progress of the outermost one.
        if ($this->populator->depth > 1) {
            return $next($seeding);
        }

        if ($seeding->container instanceof Application) {
            $this->files->delete(
                $seeding->container->storagePath(Populator::STORAGE_PATH . '/' . $seeding->classFileName() . '.json')
            );
        }

        $this->data->continue = [];

        return $next($seeding);
    }
}
