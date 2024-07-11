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

namespace pocketmine\level\generator\normal\populator;

use pocketmine\level\generator\normal\populator\helper\EnsureBelow;
use pocketmine\level\generator\normal\populator\helper\EnsureCover;
use pocketmine\block\Block;
use pocketmine\level\format\Chunk;
use pocketmine\utils\Random;

class LilyPadPopulator extends SurfaceBlockPopulator
{

    protected function canStay(int $x, int $y, int $z, Chunk $chunk): bool
    {
        return EnsureCover::ensureCover($x, $y, $z, $chunk) && EnsureBelow::ensureBelow($x, $y, $z, Block::STILL_WATER, $chunk);
    }

    protected function getBlockId(int $x, int $z, Random $random, Chunk $chunk): int
    {
        return Block::LILY_PAD;
    }

}
