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

namespace pocketmine\level\generator\normal\biome\impl\roofedforest;

use pocketmine\level\generator\normal\biome\type\GrassyBiome;
use pocketmine\level\generator\normal\populator\FlowerPopulator;
use pocketmine\level\generator\normal\populator\MushroomPopulator;
use pocketmine\level\generator\normal\populator\tree\DarkOakTreePopulator;

class RoofedForestBiome extends GrassyBiome
{

    public function __construct()
    {
        parent::__construct();

        $tree = new DarkOakTreePopulator();
        $tree->setBaseAmount(20);
        $tree->setRandomAmount(10);
        $this->addPopulator($tree);

        $flower = new FlowerPopulator();
        $flower->setBaseAmount(5);
        $this->addPopulator($flower);

        $mushroom = new MushroomPopulator();
        $mushroom->setBaseAmount(5);
        $mushroom->setRandomAmount(11);
        $this->addPopulator($mushroom);
    }

    public function getName(): string
    {
        return "Roofed Forest";
    }

}
