<?php

namespace App\Enums;

enum RoundStatus: string
{
    case Choosing = 'choosing';
    case Countdown = 'countdown';
    case Drawing = 'drawing';
    case Ended = 'ended';
    case GameOver = 'game_over';
}
