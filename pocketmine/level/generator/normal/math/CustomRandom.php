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

use pocketmine\utils\Random;

class CustomRandom extends Random
{

    public static function __test()
    {
        $r = new self(1337);
        $r2 = clone $r;

        echo "---- Testing nextBoundedInt ---" . PHP_EOL;
        for ($i = 0; $i < 4 * 2; $i++) echo ($i + 1) . ": {$r2->nextBoundedInt(10)}/10" . PHP_EOL;
        echo "---- Testing nextInt ---- " . PHP_EOL;
        for ($i = 0; $i < 4 * 2; $i++) echo ($i + 1) . ": {$r->nextInt()}" . PHP_EOL;
    }

    public function nextLong(): int
    {
        return $this->nextSignedInt();
    }

}
