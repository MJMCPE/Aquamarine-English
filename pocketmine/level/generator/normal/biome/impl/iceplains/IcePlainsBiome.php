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

namespace pocketmine\level\generator\normal\biome\impl\iceplains;

use pocketmine\level\generator\normal\biome\type\SnowyBiome;
use pocketmine\level\generator\normal\populator\TreePopulator;

class IcePlainsBiome extends SnowyBiome
{

    public function __construct()
    {
        parent::__construct();

        $tree = new TreePopulator(\pocketmine\block\Wood::SPRUCE);
        $tree->setBaseAmount(0);
        $tree->setRandomAmount(1);
        $this->addPopulator($tree);

        $this->setBaseHeight(0.125);
        $this->setHeightVariation(0.05);
    }

    public function getName(): string
    {
        return "Ice Plains";
    }

    // public function isFreezing() : bool {
    //     return true;
    // }

}
