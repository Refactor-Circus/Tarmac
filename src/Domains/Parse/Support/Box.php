<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Support;

/**
 * Where a block sits on its page, as fractions of the page's width and
 * height measured from its top left corner.
 */
final readonly class Box
{
    public function __construct(
        public float $left,
        public float $top,
        public float $width,
        public float $height,
    ) {}

    /**
     * A box from what a parser reported, kept inside the page; null when
     * any side is not a number or the box has no area.
     */
    public static function fromFractions(mixed $left, mixed $top, mixed $width, mixed $height): ?self
    {
        if (! is_numeric($left) || ! is_numeric($top) || ! is_numeric($width) || ! is_numeric($height)) {
            return null;
        }

        $left = min(1.0, max(0.0, (float) $left));
        $top = min(1.0, max(0.0, (float) $top));
        $width = min(1.0 - $left, max(0.0, (float) $width));
        $height = min(1.0 - $top, max(0.0, (float) $height));

        if ($width <= 0.0 || $height <= 0.0) {
            return null;
        }

        return new self(round($left, 6), round($top, 6), round($width, 6), round($height, 6));
    }

    /**
     * How much of the smaller of the two boxes the other covers, 0 to 1.
     */
    public function overlap(self $other): float
    {
        $width = min($this->left + $this->width, $other->left + $other->width) - max($this->left, $other->left);
        $height = min($this->top + $this->height, $other->top + $other->height) - max($this->top, $other->top);

        if ($width <= 0.0 || $height <= 0.0) {
            return 0.0;
        }

        return ($width * $height) / min($this->width * $this->height, $other->width * $other->height);
    }

    /**
     * @return array{left: float, top: float, width: float, height: float}
     */
    public function toArray(): array
    {
        return ['left' => $this->left, 'top' => $this->top, 'width' => $this->width, 'height' => $this->height];
    }
}
