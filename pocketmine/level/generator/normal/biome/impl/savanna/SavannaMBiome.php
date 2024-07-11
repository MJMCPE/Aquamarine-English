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

class SavannaMBiome extends SavannaBiome
{

    public function __construct()
    {
        parent::__construct();

        $this->setBaseHeight(0.3625);
        $this->setHeightVariation(1.225);
    }

    public function getName(): string
    {
        return "Savanna M";
    }

    public function doesOverhang(): bool
    {
        return true;
    }

}
