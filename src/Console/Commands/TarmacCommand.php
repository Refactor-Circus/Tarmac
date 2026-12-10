<?php

declare(strict_types=1);

namespace RefactorCircus\Tarmac\Console\Commands;

use Illuminate\Console\Command;

class TarmacCommand extends Command
{
    /**
     * The command signature.
     */
    protected $signature = 'tarmac:placeholder';

    /**
     * The command description.
     */
    protected $description = 'Placeholder Artisan command shipped by the package tarmac.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->line('Tarmac placeholder command executed.');

        return self::SUCCESS;
    }
}
