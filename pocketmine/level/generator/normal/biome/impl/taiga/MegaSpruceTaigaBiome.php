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

use pocketmine\level\generator\normal\populator\SpruceBigTreePopulator;

class MegaSpruceTaigaBiome extends MegaTaigaBiome
{

    public function __construct()
    {
        parent::__construct();

        $bigTrees = new SpruceBigTreePopulator();
        $bigTrees->setBaseAmount(50);
        $bigTrees->setRandomAmount(30); // invalid
        $this->addPopulator($bigTrees);
    }

    public function getName(): string
    {
        return "Mega Spruce Taiga";
    }
}
