<?php

namespace App\Enums;

enum MessageType: string
{
    case Chat = 'chat';
    case Guess = 'guess';
    case System = 'system';
    case Reaction = 'reaction';
}
