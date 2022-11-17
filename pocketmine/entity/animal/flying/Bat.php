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

namespace pocketmine\entity\animal\flying;

use pocketmine\entity\animal\FlyingAnimal;
use pocketmine\entity\Creature;

class Bat extends FlyingAnimal{

    const NETWORK_ID = 19;

    public float $width = 0.469;
    public float $length = 0.484;
    public float $height = 0.5;

    public function getSpeed(){
        return 1.0;
    }

    public function getName() : string{
        return "Bat";
    }

    public function targetOption(Creature $creature, float $distance){
        return false;
    }

    public function getDrops(){
        return [];
    }

    public function getMaxHealth(){
        return 6;
    }

}
