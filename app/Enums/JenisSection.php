<?php

namespace App\Enums;

enum JenisSection: string
{
    case LISTENING = 'listening';
    case READING = 'reading';
    case SPEAKING = 'speaking';
    case WRITING = 'writing';

    public function label(): string
    {
        return match ($this) {
            self::LISTENING => 'Listening',
            self::READING => 'Reading',
            self::SPEAKING => 'Speaking',
            self::WRITING => 'Writing',
        };
    }
}
