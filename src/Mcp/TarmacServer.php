<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Mcp;

use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;
use Laravel\Mcp\Server\ServerContext;
use Laravel\Mcp\Server\Tool;
use RefactorCircus\Keen\Facades\Keen;
use RefactorCircus\Keystone\Mcp\Server;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\ListAnalysesTool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\OutlineParseTool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\ShowAnalysisTool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\SplitParseTool;
use RefactorCircus\Tarmac\Domains\Analysis\Mcp\Tools\SuggestSchemaTool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Tools\DeleteDocumentTool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Tools\ListDocumentsTool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Tools\ShowDocumentTool;
use RefactorCircus\Tarmac\Domains\Document\Mcp\Tools\StoreDocumentTool;
use RefactorCircus\Tarmac\Domains\Extraction\Mcp\Tools\ExtractFieldsTool;
use RefactorCircus\Tarmac\Domains\Extraction\Mcp\Tools\ListExtractionsTool;
use RefactorCircus\Tarmac\Domains\Extraction\Mcp\Tools\ShowExtractionTool;
use RefactorCircus\Tarmac\Domains\Parse\Mcp\Tools\ListParsesTool;
use RefactorCircus\Tarmac\Domains\Parse\Mcp\Tools\ParseDocumentTool;
use RefactorCircus\Tarmac\Domains\Parse\Mcp\Tools\ShowParseTool;

#[Name('Tarmac')]
#[Version('1.0.0')]
#[Instructions(
    'Turn PDFs and images into data. store-document-tool uploads a file. parse-document-tool reads it into blocks (text, tables, figures, '.
    'each with its page and box) and answers at once with a pending parse; poll show-parse-tool until its status is completed or failed. '.
    'extract-fields-tool then reads the fields of a JSON Schema from the parse, again answering at once; poll show-extraction-tool. '.
    'Every extracted value cites the blocks it was read from, and needs_review marks the ones the document does not back. '.
    'For a file of several documents, split-parse-tool says which pages are which; suggest-schema-tool proposes a schema to extract with, '.
    'and outline-parse-tool gives a long document\'s table of contents. Each answers at once; poll show-analysis-tool.',
)]
final class TarmacServer extends Server
{
    /**
     * @var array<int, class-string<Tool>>
     */
    public const array TOOLS = [
        ListDocumentsTool::class,
        StoreDocumentTool::class,
        ShowDocumentTool::class,
        DeleteDocumentTool::class,
        ListParsesTool::class,
        ParseDocumentTool::class,
        ShowParseTool::class,
        ListExtractionsTool::class,
        ExtractFieldsTool::class,
        ShowExtractionTool::class,
        ListAnalysesTool::class,
        SplitParseTool::class,
        OutlineParseTool::class,
        SuggestSchemaTool::class,
        ShowAnalysisTool::class,
    ];

    /**
     * @var array<int, class-string<Tool>|Tool>
     */
    protected array $tools = self::TOOLS;

    /**
     * The declared tools, and Keen's `list-tarmac-history-tool` while
     * `tarmac.keen.history.mcp` is on and Tarmac audits; decided again for
     * every context.
     */
    public function createContext(): ServerContext
    {
        $this->tools = [...self::TOOLS, ...Keen::historyTools('tarmac')];

        return parent::createContext();
    }
}
