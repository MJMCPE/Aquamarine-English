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

use pocketmine\block\Block;


class ColdTaigaHillsBiome extends TaigaBiome
{

    public function __construct()
    {
        $this->setBaseHeight(0.45);
        $this->setHeightVariation(0.3);
    }

    public function getName(): string
    {
        return "Cold Taiga Hills";
    }

    public function getCoverBlock(int $y): int
    {
        return Block::SNOW_LAYER << 4;
    }

    public function isFreezing(): bool
    {
        return true;
    }

}
