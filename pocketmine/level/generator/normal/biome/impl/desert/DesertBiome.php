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

namespace pocketmine\level\generator\normal\biome\impl\desert;

use pocketmine\level\generator\normal\biome\type\SandyBiome;
use pocketmine\level\generator\normal\populator\CactusPopulator;
use pocketmine\level\generator\normal\populator\DeadBushPopulator;

class DesertBiome extends SandyBiome
{

    public function __construct()
    {

        $cactus = new CactusPopulator();
        $cactus->setBaseAmount(2);
        $this->addPopulator($cactus);

        $deadbush = new DeadBushPopulator();
        $deadbush->setBaseAmount(2);
        $this->addPopulator($deadbush);

        $this->setBaseHeight(0.125);
        $this->setHeightVariation(0.05);
    }

    public function getName(): string
    {
        return "Desert";
    }

}
