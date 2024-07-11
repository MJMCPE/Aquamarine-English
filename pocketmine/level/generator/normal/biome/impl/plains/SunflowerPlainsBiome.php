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

namespace pocketmine\level\generator\normal\biome\impl\plains;

use pocketmine\level\generator\normal\populator\DoublePlantPopulator;

class SunflowerPlainsBiome extends PlainsBiome
{

    public function __construct()
    {
        parent::__construct();

        $sunflower = new DoublePlantPopulator(0);
        $sunflower->setBaseAmount(8);
        $sunflower->setRandomAmount(5);
        $this->addPopulator($sunflower);
    }

    public function getName(): string
    {
        return "Sunflower Plains";
    }
}
