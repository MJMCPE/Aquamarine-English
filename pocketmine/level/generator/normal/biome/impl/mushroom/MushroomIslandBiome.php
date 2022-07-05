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

namespace pocketmine\level\generator\normal\biome\impl\mushroom;

use pocketmine\level\generator\normal\biome\type\GrassyBiome;
use pocketmine\level\generator\normal\populator\MushroomPopulator;
use pocketmine\block\Block;

class MushroomIslandBiome extends GrassyBiome
{

    public function __construct()
    {
        $mushroomPopulator = new MushroomPopulator();
        $mushroomPopulator->setBaseAmount(1);
        $this->addPopulator($mushroomPopulator);

        $this->setBaseHeight(0.2);
        $this->setHeightVariation(0.3);
    }

    public function getName(): string
    {
        return "Mushroom Island";
    }

    public function getSurfaceBlock(int $y): int
    {
        return Block::MYCELIUM;
    }
}
