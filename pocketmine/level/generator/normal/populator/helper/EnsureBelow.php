<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\level\generator\normal\populator\helper;

use pocketmine\level\format\Chunk;

class EnsureBelow
{

    private function __construct()
    {
    }

    public static function ensureBelow(int $x, int $y, int $z, int $id, Chunk $chunk): bool
    {
        return $chunk->getBlockId($x, $y - 1, $z) === $id;
    }

}
