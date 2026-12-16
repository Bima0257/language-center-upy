<?php

namespace App\Enums;

/**
 * Cara pelaksanaan ujian resmi.
 */
enum PelaksanaanUjian: string
{
    case ONLINE = 'online';
    case OFFLINE = 'offline';
}
