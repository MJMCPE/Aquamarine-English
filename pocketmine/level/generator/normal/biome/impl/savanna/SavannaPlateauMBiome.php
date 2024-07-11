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

namespace pocketmine\level\generator\normal\biome\impl\savanna;

class SavannaPlateauMBiome extends SavannaPlateauBiome
{

    public function __construct()
    {
      parent::__construct();
        $this->setBaseHeight(1.05);
        $this->setHeightVariation(1.2125001);
    }

    public function getName(): string
    {
        return "Savanna Plateau M";
    }

    public function doesOverhang(): bool
    {
        return true;
    }

}
