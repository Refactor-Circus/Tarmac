<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Enums;

/**
 * What a block of a parsed page is.
 */
enum BlockType: string
{
    case Title = 'title';
    case Heading = 'heading';
    case Text = 'text';
    case List = 'list';
    case Table = 'table';
    case Figure = 'figure';
    case Form = 'form';
    case Header = 'header';
    case Footer = 'footer';
    case Other = 'other';

    /**
     * The type a parser named, or `other` for one Tarmac does not know.
     */
    public static function fromName(mixed $name): self
    {
        return is_string($name) ? (self::tryFrom(strtolower(trim($name))) ?? self::Other) : self::Other;
    }

    /**
     * Whether the block is a title or a heading: the blocks that may carry
     * a level.
     */
    public function heading(): bool
    {
        return $this === self::Title || $this === self::Heading;
    }

    /**
     * Whether the block repeats on every page and says nothing of its own:
     * left out of the parse's markdown, kept as a block.
     */
    public function furniture(): bool
    {
        return in_array($this, [self::Header, self::Footer], true);
    }
}
