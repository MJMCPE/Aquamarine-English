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


class ExtremeHillsEdgeBiome extends ExtremeHillsBiome
{

    public function __construct()
    {
        parent::__construct(true);

        $this->setBaseHeight(0.8);
        $this->setHeightVariation(0.3);
    }

    public function getName(): string
    {
        return "Extreme Hills Edge";
    }

}
