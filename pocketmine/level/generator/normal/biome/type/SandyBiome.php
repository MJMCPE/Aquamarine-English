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

namespace pocketmine\level\generator\normal\biome\type;

use pocketmine\block\Block;

abstract class SandyBiome extends CoveredBiome
{

    public function getSurfaceDepth(int $y): int
    {
        return 3;
    }

    public function getSurfaceBlock(int $y): int
    {
        return Block::SAND;
    }

    public function getGroundDepth(int $y): int
    {
        return 2;
    }

    public function getGroundBlock(int $y): int
    {
        return Block::SANDSTONE;
    }

}
