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
use pocketmine\level\generator\normal\populator\TreePopulator;


class TaigaBiome extends GrassyBiome
{

    public function __construct()
    {
        parent::__construct();

        $trees = new TreePopulator(\pocketmine\block\Wood::SPRUCE);
        $trees->setBaseAmount(30);
        $trees->setRandomAmount(50);
        $this->addPopulator($trees);

        $this->setBaseHeight(0.2);
        $this->setHeightVariation(0.2);
    }

    public function getName(): string
    {
        return "Taiga";
    }
}
