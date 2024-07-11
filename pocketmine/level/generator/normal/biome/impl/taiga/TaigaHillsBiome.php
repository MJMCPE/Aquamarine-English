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

namespace pocketmine\level\generator\normal\biome\impl\taiga;

use pocketmine\level\generator\normal\biome\type\GrassyBiome;


class TaigaHillsBiome extends GrassyBiome
{

    public function __construct()
    {
        parent::__construct();

        $this->setBaseHeight(0.25);
        $this->setHeightVariation(0.8);
    }

    public function getName(): string
    {
        return "Taiga Hills";
    }
}
