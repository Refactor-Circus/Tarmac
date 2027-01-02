<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Mcp\Server\Tool;
use RefactorCircus\Keystone\Testing\FakePermissions;
use RefactorCircus\Keystone\Testing\McpTools;
use RefactorCircus\Keystone\Testing\Parity;
use RefactorCircus\Tarmac\Domains\Document\Models\DocumentModel;
use RefactorCircus\Tarmac\Facades\Tarmac;
use RefactorCircus\Tarmac\Mcp\TarmacServer;
use RefactorCircus\Tarmac\Support\Authorization\TarmacAbilities;
use RefactorCircus\Tarmac\Tests\PennantTestCase;
use RefactorCircus\Tarmac\Tests\TestCase;

uses(TestCase::class)->in('Feature');
uses(PennantTestCase::class)->in('Pennant');

/**
 * Lets a test boot the application again with config set before the
 * providers boot, for what Tarmac reads only at boot:
 *
 *     uses(RebootsWithConfig::class);
 *
 *     $this->rebootWith(['tarmac.mcp.web.enabled' => false]);
 */
trait RebootsWithConfig
{
    /** @var array<string, mixed> */
    private static array $bootConfig = [];

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        foreach (self::$bootConfig as $key => $value) {
            $app['config']->set($key, $value);
        }
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function rebootWith(array $config): void
    {
        self::$bootConfig = $config;

        try {
            $this->refreshApplication();
        } finally {
            self::$bootConfig = [];

            Container::setInstance($this->app);
            Facade::clearResolvedInstances();
            Facade::setFacadeApplication($this->app);
        }

        $this->cachedTestMigratorProcessors = [];
        $this->defineDatabaseMigrations();

        Storage::fake('documents');
    }
}

function user(string $name = 'Ada Lovelace'): User
{
    return User::forceCreate(['name' => $name, 'email' => str($name)->slug().'@example.com', 'password' => 'secret']);
}

/**
 * A user holding every Tarmac ability, as the built-in admin role does.
 */
function admin(string $name = 'Ada Lovelace', ?FakePermissions $permissions = null): User
{
    $user = user($name);
    $permissions ??= FakePermissions::install();

    foreach (array_keys(TarmacAbilities::ABILITIES) as $ability) {
        $permissions->grant($user, $ability);
    }

    return $user;
}

/**
 * A user holding what the built-in member role does.
 */
function member(string $name = 'Grace Hopper', ?FakePermissions $permissions = null): User
{
    $user = user($name);
    $permissions ??= FakePermissions::install();

    foreach (TarmacAbilities::MEMBER as $ability) {
        $permissions->grant($user, $ability);
    }

    return $user;
}

/**
 * The bytes of a file `finfo` reads as a PDF.
 */
function pdf(string $text = 'Invoice 1234'): string
{
    return "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n% {$text}\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n";
}

/**
 * The bytes of a one-pixel PNG.
 */
function png(): string
{
    return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', true);
}

/**
 * A stored document, uploaded by the given user.
 */
function document(?User $owner = null, string $name = 'invoice.pdf', ?string $bytes = null): DocumentModel
{
    return Tarmac::store($name, $bytes ?? pdf(), $owner);
}

/**
 * A schema for the invoice the tests read: a number, a total, and lines.
 *
 * @return array<string, mixed>
 */
function invoiceSchema(): array
{
    return [
        'type' => 'object',
        'required' => ['invoice_number', 'total'],
        'properties' => [
            'invoice_number' => ['type' => 'string', 'description' => 'The invoice number.'],
            'total' => ['type' => 'number', 'description' => 'The amount due.'],
            'paid' => ['type' => 'boolean'],
            'lines' => ['type' => 'array', 'items' => ['type' => 'object', 'required' => ['sku'], 'properties' => [
                'sku' => ['type' => 'string'],
                'quantity' => ['type' => 'integer'],
            ]]],
        ],
    ];
}

/**
 * Call a Tarmac MCP tool as a client does, with its output schema checked.
 *
 * @param  class-string<Tool>  $tool
 * @param  array<string, mixed>  $arguments
 */
function mcpTool(string $tool, array $arguments = []): TestResponse
{
    return McpTools::call(TarmacServer::class, $tool, $arguments);
}

/**
 * Actions missing from the JSON API or MCP.
 *
 * @return array<string, array<int, string>>
 */
function parityGaps(): array
{
    $root = dirname(__DIR__).'/src';

    // What only a run itself does is no operation of the API: it settles
    // its parse, its extraction and its analysis. Adopting a file reads any
    // path on any disk, so only the app's own code may ask for it.
    $internal = array_fill_keys(['SettleParseAction', 'SettleExtractionAction', 'SettleAnalysisAction', 'AdoptDocumentAction'], ['http', 'mcp']);

    return Parity::gaps($root.'/Domains/*/Actions/*.php', [
        'http' => $root.'/Domains/*/Http/Requests/*.php',
        'mcp' => $root.'/Domains/*/Mcp/Requests/*.php',
    ], $internal);
}
