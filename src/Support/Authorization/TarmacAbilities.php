<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Support\Authorization;

use RefactorCircus\Keystone\Authorization\Abilities;

/**
 * The abilities Tarmac checks, declared in Keystone's `Abilities` registry
 * from `TarmacServiceProvider::boot()`, so a role store can list and grant
 * them. The bundled policies ask them by the names in `tarmac.abilities`.
 */
final class TarmacAbilities
{
    public const string PROCESS = 'tarmac.documents.process';

    public const string VIEW_ANY_DOCUMENT = 'tarmac.documents.view-any';

    public const string VIEW_AUDIT = 'tarmac.audit.view';

    /**
     * Every ability Tarmac declares, with its description.
     *
     * @var array<string, string>
     */
    public const array ABILITIES = [
        self::PROCESS => 'Upload documents, and parse and extract from your own.',
        self::VIEW_ANY_DOCUMENT => 'Read, process and delete other people\'s documents.',
        self::VIEW_AUDIT => "Read Tarmac's whole history in the audit log.",
    ];

    /**
     * The abilities the built-in `member` role gets; `admin` gets all.
     *
     * @var list<string>
     */
    public const array MEMBER = [self::PROCESS];

    /**
     * The config key (under `tarmac.abilities`) of each ability.
     *
     * @var array<string, string>
     */
    public const array KEYS = [
        'process' => self::PROCESS,
        'view_any_document' => self::VIEW_ANY_DOCUMENT,
        'view_audit' => self::VIEW_AUDIT,
    ];

    public static function define(Abilities $abilities): void
    {
        foreach (self::ABILITIES as $ability => $description) {
            $abilities->define($ability, $description, self::grantTo($ability));
        }
    }

    /**
     * The default roles an ability is granted to.
     *
     * @return array<int, string>
     */
    public static function grantTo(string $ability): array
    {
        if (! array_key_exists($ability, self::ABILITIES)) {
            return [];
        }

        return in_array($ability, self::MEMBER, true) ? ['admin', 'member'] : ['admin'];
    }

    /**
     * The ability name configured under `tarmac.abilities.{key}`, or
     * Tarmac's own.
     */
    public static function name(string $key): string
    {
        $ability = config('tarmac.abilities.'.$key);

        return is_string($ability) && $ability !== '' ? $ability : self::KEYS[$key];
    }
}
