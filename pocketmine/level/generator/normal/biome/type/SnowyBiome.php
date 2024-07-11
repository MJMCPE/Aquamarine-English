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

namespace pocketmine\level\generator\normal\biome\type;

use pocketmine\level\generator\normal\populator\WaterIcePopulator;
use pocketmine\block\Block;

abstract class SnowyBiome extends GrassyBiome
{

    public function __construct()
    {
        parent::__construct();

        $waterIce = new WaterIcePopulator();
        $this->addPopulator($waterIce);
    }

    public function getCoverBlock(int $y): int
    {
        return Block::SNOW_LAYER << 4;
    }

}
