<?php

namespace Laragear\Populate\Pipes;

use Closure;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Enumerable;
use Illuminate\Support\Str;
use Laragear\Populate\Attributes\SeedStep;
use Laragear\Populate\ContinueData;
use Laragear\Populate\Exceptions\SkipSeeding;
use Laragear\Populate\Seeder;
use Laragear\Populate\Seeding;
use ReflectionMethod;
use Throwable;
use function is_int;
use function method_exists;

/**
 * @internal
 */
class WrapSeedSteps
{
    /**
     * Create a new Wrap Seed Steps instance.
     */
    public function __construct(protected ContinueData $data)
    {
        //
    }

    /**
     * Handle the incoming seeding.
     */
    public function handle(Seeding $seeding, Closure $next): mixed
    {
        $withoutEvents = $this->seederWithoutModelEvents($seeding->seeder);

        $seeding->steps->transform(
            function (ReflectionMethod $method) use ($seeding, $withoutEvents): Closure {
                return function () use ($seeding, $method, $withoutEvents): void {
                    $seedStep = $this->parseMethodAttribute($method, $withoutEvents);

                    if ($this->seedStepAlreadyRan($seeding, $method->name, $seedStep)) {
                        return;
                    }

                    $result = $this->handleSeedStep(
                        $seeding, $method, $seedStep, $seeding->parameters[$method->name] ?? [],
                    );

                    if ($result === true || is_int($result)) {
                        $text = '<fg=green;options=bold>DONE</>';

                        // If the results is an integer, add it as part of the results.
                        if (is_int($result)) {
                            $text = "<fg=gray>($result)</> " . $text;
                        }

                        $seeding->twoColumn("~ $seedStep->as", $text);

                        $this->data->continue[$seeding->seeder::class][$method->name] = true;
                    }
                };
            },
        );

        return $next($seeding);
    }

    /**
     * Check if the method already ran.
     */
    protected function seedStepAlreadyRan(Seeding $seeding, string $method, SeedStep $step): bool
    {
        if (isset($this->data->continue[$seeding->seeder::class][$method])) {
            $seeding->twoColumn("~ $step->as", '<fg=gray;options=bold>CONTINUE</>');

            return true;
        }

        return false;
    }

    /**
     * Parse the results of the Seed Step result.
     */
    protected function parseResult(mixed $result): int|bool
    {
        return match(true) {
            is_int($result) => $result,
            // A Factory without "count()" creates a single Model, whose count() queries the whole table.
            $result instanceof Factory => ($created = $result->create()) instanceof Model ? 1 : $created->count(),
            $result instanceof Model => $result->push(),
            $result instanceof Enumerable => $result->each(fn (Model $model) => $model->push())->count(),
            default => true
        };
    }

    /**
     * Call the Seed Step of the Seeder.
     *
     * @throws \Throwable
     */
    protected function handleSeedStep(
        Seeding $seeding,
        ReflectionMethod $method,
        SeedStep $step,
        array $parameters,
    ): int|bool {
        try {
            $result = $this->inTransaction(
                $seeding,
                fn (): int|bool => $this->parseResult(
                    $this->runSeedStep($seeding, $method, $parameters, $step->withoutModelEvents)
                ),
            );
        } catch (SkipSeeding $e) {
            return $this->outputSeedStepSkipped($seeding, $step, $e);
        } catch (UniqueConstraintViolationException $e) {
            if ($seeding->seeder->useTransactions && $step->retryUnique > 0) {
                $seeding->twoColumn("~ $step->as", '<fg=yellow;options=bold>RETRY UNIQUE</>');

                --$step->retryUnique;

                return $this->handleSeedStep($seeding, $method, $step, $seeding->parameters[$method->name] ?? []);
            }

            $this->throwStepError($seeding, $step, $e);
        } catch (Throwable $e) {
            $this->throwStepError($seeding, $step, $e);
        }

        return $result;
    }

    /**
     * Runs the callback inside the seeding transaction, if any.
     *
     * @param  \Closure(): (int|bool)  $callback
     */
    protected function inTransaction(Seeding $seeding, Closure $callback): int|bool
    {
        return $seeding->transaction ? ($seeding->transaction)($callback) : $callback();
    }

    /**
     * Check if the entire seeder uses Model Events.
     */
    protected function seederWithoutModelEvents(Seeder $seeder): bool
    {
        return isset(array_flip(class_uses_recursive($seeder))[WithoutModelEvents::class]);
    }

    /**
     * Executes the Seed Step.
     */
    protected function runSeedStep(Seeding $seeding, ReflectionMethod $method, array $parameters, bool $silent): mixed
    {
        if ($silent) {
            if (method_exists($seeding->seeder, 'withoutModelEvents')) {
                return $seeding->seeder->withoutModelEvents(
                    fn(): mixed => $seeding->container->call([$seeding->seeder, $method->name], $parameters),
                )();
            }

            return Model::withoutEvents(
                fn(): mixed => $seeding->container->call([$seeding->seeder, $method->name], $parameters),
            );
        }

        return $seeding->container->call([$seeding->seeder, $method->name], $parameters);
    }

    /**
     * Parse the Method Attribute to retrieve the output name and events configuration.
     */
    protected function parseMethodAttribute(ReflectionMethod $method, bool $withoutModelEvents): SeedStep
    {
        /** @var \Laragear\Populate\Attributes\SeedStep $attribute */
        $attribute = Arr::first($method->getAttributes(SeedStep::class))?->newInstance()
            ?? new SeedStep();

        $attribute->as = $attribute->as ?: Str::ucfirst(Str::snake($method->name, ' '));
        $attribute->withoutModelEvents ??= $withoutModelEvents;

        return $attribute;
    }

    /**
     * Outputs the Seed Step that was skipped to the console.
     */
    protected function outputSeedStepSkipped(Seeding $seeding, SeedStep $seedStep, SkipSeeding $e): false
    {
        $seeding->twoColumn("~ $seedStep->as", '<fg=blue;options=bold>SKIPPED</>');

        if ($e->getMessage()) {
            $seeding->comment("  {$e->getMessage()}");
        }

        return false;
    }

    /**
     * Throws an exception and output in the console when the Seed Step errors.
     */
    protected function throwStepError(Seeding $seeding, SeedStep $step, Throwable $e): never
    {
        $seeding->twoColumn("! $step->as", '<fg=red;options=bold>ERROR</>');

        throw $e;
    }
}
