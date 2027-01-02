<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Domains\Extraction\Events;

use Illuminate\Queue\SerializesModels;
use RefactorCircus\Keen\Contracts\UnauditedActionEvent;
use RefactorCircus\Keystone\Contracts\ActionFailedEvent;
use RefactorCircus\Keystone\Events\DispatchesFailure;
use RefactorCircus\Tarmac\Domains\Extraction\Enums\ExtractionStatus;
use RefactorCircus\Tarmac\Domains\Extraction\Models\ExtractionModel;
use Throwable;

/**
 * `SettleExtractionAction` threw after it announced
 * `ExtractionSettlingActionEvent`. Carries what that event does, plus the
 * exception, which still reaches the caller.
 */
final class ExtractionSettlingFailedActionEvent implements ActionFailedEvent, UnauditedActionEvent
{
    use DispatchesFailure;
    use SerializesModels;

    public function __construct(
        public Throwable $exception,
        public ExtractionModel $extraction,
        public ExtractionStatus $status,
    ) {}
}
