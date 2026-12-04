<?php

declare(strict_types=1);

namespace Laravelcm\Gamify\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\GeneratorCommand;

#[Description('Create a Gamify point type class.')]
#[Signature('gamify:point {name}')]
final class MakePointCommand extends GeneratorCommand
{
    /**
     * @var string
     */
    protected $type = 'Point';

    protected function getStub(): string
    {
        return __DIR__.'/stubs/point.stub';
    }

    /**
     * @param  string  $rootNamespace  The root namespace
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Gamify\Points';
    }
}
