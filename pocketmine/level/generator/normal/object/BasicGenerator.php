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

namespace pocketmine\level\generator\normal\object;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

abstract class BasicGenerator
{

    //also autism, see below
    public abstract function generate(ChunkManager $level, Random $rand, Vector3 $position): bool;

    public function setDecorationDefaults(): void
    {
    }

    protected function setBlockAndNotifyAdequately(ChunkManager $level, Vector3 $pos, Block $state): void
    {
        $this->setBlock($level, $pos, $state);
    }

    //what autism is this? why are we using floating-point vectors for setting block IDs?
    protected function setBlock(ChunkManager $level, Vector3 $v, Block $b): void
    {
        $level->setBlockIdAt($v->getFloorX(), $v->getFloorY(), $v->getFloorZ(), $b->getId());
        $level->setBlockDataAt($v->getFloorX(), $v->getFloorY(), $v->getFloorZ(), $b->getVariant());
    }
}
