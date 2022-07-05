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

namespace pocketmine\level\generator\normal\biome;

use pocketmine\level\generator\biome\Biome;

class EmptyBiome extends Biome
{

    public function __construct()
    {
        parent::__construct();

        $this->setBaseHeight(0.2);
        $this->setHeightVariation(0.05);

    }

    public function getId(): int
    {
        return Biome::VOID;
    }

    public function getName(): string
    {
        return "Empty";
    }

}
