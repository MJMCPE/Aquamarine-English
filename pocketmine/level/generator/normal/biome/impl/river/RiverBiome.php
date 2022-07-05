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

namespace pocketmine\level\generator\normal\biome\impl\river;

use pocketmine\level\generator\normal\biome\type\WateryBiome;

class RiverBiome extends WateryBiome
{

    public function __construct()
    {
        parent::__construct();

        $this->setBaseHeight(-0.5);
        $this->setHeightVariation(0);
    }

    public function getName(): string
    {
        return "River";
    }

}
