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

namespace pocketmine\level\generator\normal\biome\impl\jungle;

use pocketmine\level\generator\normal\populator\tree\JungleFloorPopulator;

class JungleMBiome extends JungleBiome
{

    public function __construct()
    {
        parent::__construct();

        $floor = new JungleFloorPopulator();
        $floor->setBaseAmount(10);
        $floor->setRandomAmount(5);
        $this->addPopulator($floor);

        $this->setBaseHeight(0.2);
        $this->setHeightVariation(0.4);
    }

    public function getName(): string
    {
        return "Jungle M";
    }
}
