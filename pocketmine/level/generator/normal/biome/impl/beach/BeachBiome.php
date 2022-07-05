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
use pocketmine\level\generator\normal\populator\SugarcanePopulator;

class BeachBiome extends SandyBiome
{

    public function __construct()
    {

        $sugarcane = new SugarcanePopulator();
        $sugarcane->setBaseAmount(8);
        $sugarcane->setRandomAmount(5);

        $this->addPopulator($sugarcane);

        $this->setBaseHeight(0.0);
        $this->setHeightVariation(0.025);
    }

    public function getName(): string
    {
        return "Beach";

    }

}
