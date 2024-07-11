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

namespace pocketmine\level\generator\normal\biome\impl\forest;

class ForestHillsBiome extends ForestBiome
{

    public function __construct(int $type = self::TYPE_NORMAL)
    {
        parent::__construct($type);

        $this->setBaseHeight(0.45);
        $this->setHeightVariation(0.3);
    }

    public function getName(): string
    {
        switch ($this->type) {
            case self::TYPE_BIRCH:
                return "Birch Forest Hills";
            case self::TYPE_BIRCH_TALL:
                return "Birch Forest Hills M";
            default:
                return "Forest Hills";
        }
    }

}
