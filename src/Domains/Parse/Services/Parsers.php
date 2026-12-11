<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Services;

use Closure;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use RefactorCircus\Tarmac\Domains\Parse\Contracts\Parser;
use RefactorCircus\Tarmac\Domains\Parse\Exceptions\ParserException;

/**
 * The parsers a document can be read with: those of `tarmac.parsers`, and
 * any added at runtime with `extend()`, which win over a configured parser
 * of the same name.
 */
final class Parsers
{
    /**
     * @var array<string, Parser|(Closure(Container): Parser)>
     */
    private array $extensions = [];

    public function __construct(
        private readonly Container $container,
        private readonly Repository $config,
    ) {}

    /**
     * Add a parser: an instance, or a callback that builds one.
     *
     * @param  Parser|(Closure(Container): Parser)  $parser
     */
    public function extend(string $name, Parser|Closure $parser): void
    {
        $this->extensions[$name] = $parser;
    }

    /**
     * The parser used when none is named: `tarmac.parser`.
     */
    public function default(): string
    {
        $name = $this->config->get('tarmac.parser');

        return is_string($name) && $name !== '' ? $name : 'vision';
    }

    public function has(string $name): bool
    {
        return in_array($name, $this->names(), true);
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_values(array_unique([...array_keys($this->configured()), ...array_keys($this->extensions)]));
    }

    public function for(string $name): Parser
    {
        $extension = $this->extensions[$name] ?? null;

        if ($extension instanceof Parser) {
            return $extension;
        }

        if ($extension instanceof Closure) {
            return $extension($this->container);
        }

        $class = $this->configured()[$name] ?? throw ParserException::forUnknown($name);
        $parser = $this->container->make($class);

        return $parser instanceof Parser ? $parser : throw ParserException::forInvalid($name);
    }

    /**
     * @return array<string, string>
     */
    private function configured(): array
    {
        $parsers = [];

        foreach ((array) $this->config->get('tarmac.parsers', []) as $name => $class) {
            if (is_string($name) && is_string($class) && $class !== '') {
                $parsers[$name] = $class;
            }
        }

        return $parsers;
    }
}
