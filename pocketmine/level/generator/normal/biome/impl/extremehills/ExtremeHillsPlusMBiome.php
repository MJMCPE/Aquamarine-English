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

namespace pocketmine\level\generator\normal\biome\impl\extremehills;

class ExtremeHillsPlusMBiome extends ExtremeHillsMBiome
{

    public function __construct()
    {
        parent::__construct(false);

        $this->setBaseHeight(2);
        $this->setHeightVariation(1.2);
    }

    public function getName(): string
    {
        return "Extreme Hills+ M";
    }

    public function doesOverhang(): bool
    {
        return false;
    }
}
