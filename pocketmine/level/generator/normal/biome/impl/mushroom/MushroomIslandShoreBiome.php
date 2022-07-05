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

namespace pocketmine\level\generator\normal\biome\impl\mushroom;

class MushroomIslandShoreBiome extends MushroomIslandBiome
{

    public function __construct()
    {
        parent::__construct();

        $this->setBaseHeight(0);
        $this->setHeightVariation(0.025);
    }

    public function getName(): string
    {
        return "Mushroom Island Shore";
    }
}
