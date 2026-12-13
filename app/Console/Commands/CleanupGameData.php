<?php

namespace App\Console\Commands;

use App\Services\RoomService;
use Illuminate\Console\Command;

class CleanupGameData extends Command
{
    protected $signature = 'drawguess:cleanup';

    protected $description = 'Remove inactive players, empty rooms, and expired game sessions';

    public function handle(RoomService $roomService): int
    {
        $roomService->cleanupInactive();

        $this->info('Cleanup completed successfully.');

        return self::SUCCESS;
    }
}
