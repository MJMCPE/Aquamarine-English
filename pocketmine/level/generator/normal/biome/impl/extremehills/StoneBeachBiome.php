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

namespace pocketmine\level\generator\normal\biome\impl\extremehills;

use pocketmine\level\generator\normal\biome\type\CoveredBiome;

class StoneBeachBiome extends CoveredBiome
{

    public function __construct()
    {
        $this->setBaseHeight(0.175);
        $this->setHeightVariation(0.05);
    }

    public function getSurfaceDepth(int $y): int
    {
        return 0;
    }

    public function getSurfaceBlock(int $y): int
    {
        return 0;
    }

    public function getGroundDepth(int $y): int
    {
        return 0;
    }

    public function getGroundBlock(int $y): int
    {
        return 0;
    }

    public function getName(): string
    {
        return "Stone Beach";
    }

}
