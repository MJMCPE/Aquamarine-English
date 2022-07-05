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

namespace pocketmine\level\generator\normal\biome\impl\mesa;

class MesaPlateauMBiome extends MesaBiome
{

    public function __construct()
    {
        parent::__construct();

        $this->setMoundHeight(10);
    }

    public function getName(): string
    {
        return "Mesa Plateau M";
    }

    protected function getMoundFrequency(): float
    {
        return 1 / 50;
    }

    protected function minHill(): float
    {
        return 0.1;
    }

}
