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

use pocketmine\level\generator\normal\populator\WaterIcePopulator;

class FrozenRiverBiome extends RiverBiome
{

    public function __construct()
    {
        parent::__construct();

        $ice = new WaterIcePopulator();
        $this->addPopulator($ice);
    }

    public function getName(): string
    {
        return "Frozen River";
    }

    public function isFreezing(): bool
    {
        return true;
    }

}
