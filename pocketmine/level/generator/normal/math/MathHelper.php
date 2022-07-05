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

namespace pocketmine\level\generator\normal\math;

class MathHelper
{

    private function __construct()
    {
    }

    public static function denormalizeClamp(float $lowerBnd, float $upperBnd, float $slide): float
    {
        return $slide < 0.0 ? $lowerBnd : ($slide > 1.0 ? $upperBnd : $lowerBnd + ($upperBnd - $lowerBnd) * $slide);
    }

}
