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

namespace pocketmine\level\generator\normal\biome\impl\beach;

use pocketmine\level\generator\normal\biome\type\SandyBiome;
use pocketmine\level\generator\normal\populator\WaterIcePopulator;
use pocketmine\block\Block;

class ColdBeachBiome extends SandyBiome
{

    public function __construct()
    {
        $ice = new WaterIcePopulator();
        $this->addPopulator($ice);

        $this->setBaseHeight(0);
        $this->setHeightVariation(0.025);
    }

    public function getCoverBlock(int $y): int
    {
        return Block::SNOW_LAYER << 4;
    }

    public function getName(): string
    {
        return "Cold Beach";
    }

    public function isFreezing(): bool
    {
        return true;
    }

}
