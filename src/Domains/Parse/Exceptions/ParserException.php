<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Parse\Exceptions;

use RefactorCircus\Tarmac\Exceptions\TarmacException;
use Throwable;

/**
 * A parser could not be found, or could not read a document.
 */
final class ParserException extends TarmacException
{
    public static function forUnknown(string $parser): self
    {
        return new self("No parser [{$parser}] is configured in tarmac.parsers.");
    }

    public static function forInvalid(string $parser): self
    {
        return new self("The parser [{$parser}] does not implement Tarmac's Parser contract.");
    }

    public static function forTimeout(string $parse, int $attempts): self
    {
        return new self("The parser had no result for parse [{$parse}] after being asked {$attempts} times.");
    }

    public static function forNotPending(string $parser): self
    {
        return new self("The parser [{$parser}] answers at once and has no pending parse to ask about.");
    }

    public static function forMissingSdk(string $parser): self
    {
        return new self("The [{$parser}] parser needs aws/aws-sdk-php: composer require aws/aws-sdk-php.");
    }

    public static function forNeedsS3(string $disk): self
    {
        return new self("The parser reads the document from S3, and it is on the [{$disk}] disk, which is not an s3 disk. Point tarmac.documents.disk at one.");
    }

    public static function forFailedJob(string $service, string $job, string $reason): self
    {
        return new self("{$service} job [{$job}] failed: {$reason}");
    }

    public static function forProvider(string $service, string $operation, Throwable $previous): self
    {
        return new self("{$service} could not {$operation}: {$previous->getMessage()}", previous: $previous);
    }

    public static function forTooLong(string $parser, int $pages, int $limit): self
    {
        return new self("The document has {$pages} pages, more than the {$limit} the [{$parser}] parser reads (tarmac.vision). Read it with another parser.");
    }

    public static function forMissingSetting(string $parser, string $setting): self
    {
        return new self("The [{$parser}] parser needs {$setting} to be set.");
    }

    public static function forUnreadableResult(string $parser, string $what): self
    {
        return new self("The [{$parser}] parser's result could not be read: {$what}");
    }

    public static function forUnreadableAnswer(string $parser): self
    {
        return new self("The [{$parser}] parser's model answered with no blocks.");
    }
}
