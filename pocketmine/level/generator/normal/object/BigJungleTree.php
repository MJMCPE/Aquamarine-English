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

class BigJungleTree extends HugeTree
{

    public function __construct(int $baseHeightIn, int $extraRandomHeight, Block $woodMetadata, Block $leavesMetadata)
    {
        parent::__construct($baseHeightIn, $extraRandomHeight, $woodMetadata, $leavesMetadata);
    }

    public function generate(ChunkManager $level, Random $rand, Vector3 $position): bool
    {
        $height = $this->getHeight($rand);

        if (!$this->ensureGrowable($level, $rand, $position, $height)) {
            return false;
        } else {
            $this->createCrown($level, $position->up($height), 2);

            for ($j = $position->getY() + $height - 2 - $rand->nextBoundedInt(4); $j > $position->getY() + $height / 2; $j -= 2 + $rand->nextBoundedInt(4)) {
                $f = $rand->nextFloat() * ((float)M_PI * 2.0);
                $k = ($position->getX() + (0.5 + cos($f) * 4.0));
                $l = ($position->getZ() + (0.5 + sin($f) * 4.0));

                for ($i1 = 0; $i1 < 5; ++$i1) {
                    $k = ($position->getX() + (1.5 + cos($f) * (float)$i1));
                    $l = ($position->getZ() + (1.5 + sin($f) * (float)$i1));
                    $this->setBlockAndNotifyAdequately($level, new Vector3($k, $j - 3 + $i1 / 2, $l), $this->woodMetadata);
                }

                $j2 = 1 + $rand->nextBoundedInt(2);
                $j1 = $j;

                for ($k1 = $j - $j2; $k1 <= $j1; ++$k1) {
                    $l1 = $k1 - $j1;
                    $this->growLeavesLayer($level, new Vector3($k, $k1, $l), 1 - $l1);
                }
            }

            for ($i2 = 0; $i2 < $height; ++$i2) {
                $blockpos = $position->up($i2);

                if ($this->canOverride(Block::get($level->getBlockIdAt($blockpos->getFloorX(), $blockpos->getFloorY(), $blockpos->getFloorZ())))) {
                    $this->setBlockAndNotifyAdequately($level, $blockpos, $this->woodMetadata);

                    if ($i2 > 0) {
                        $this->placeVine($level, $rand, $blockpos->west(), 8);
                        $this->placeVine($level, $rand, $blockpos->north(), 1);
                    }
                }

                if ($i2 < $height - 1) {
                    $blockpos1 = $blockpos->east();

                    if ($this->canOverride(Block::get($level->getBlockIdAt($blockpos1->getFloorX(), $blockpos1->getFloorY(), $blockpos1->getFloorZ())))) {
                        $this->setBlockAndNotifyAdequately($level, $blockpos1, $this->woodMetadata);

                        if ($i2 > 0) {
                            $this->placeVine($level, $rand, $blockpos1->east(), 2);
                            $this->placeVine($level, $rand, $blockpos1->north(), 1);
                        }
                    }

                    $blockpos2 = $blockpos->south()->east();

                    if ($this->canOverride(Block::get($level->getBlockIdAt($blockpos2->getFloorX(), $blockpos2->getFloorY(), $blockpos2->getFloorZ())))) {
                        $this->setBlockAndNotifyAdequately($level, $blockpos2, $this->woodMetadata);

                        if ($i2 > 0) {
                            $this->placeVine($level, $rand, $blockpos2->east(), 2);
                            $this->placeVine($level, $rand, $blockpos2->south(), 4);
                        }
                    }

                    $blockpos3 = $blockpos->south();

                    if ($this->canOverride(Block::get($level->getBlockIdAt($blockpos3->getFloorX(), $blockpos3->getFloorY(), $blockpos3->getFloorZ())))) {
                        $this->setBlockAndNotifyAdequately($level, $blockpos3, $this->woodMetadata);

                        if ($i2 > 0) {
                            $this->placeVine($level, $rand, $blockpos3->west(), 8);
                            $this->placeVine($level, $rand, $blockpos3->south(), 4);
                        }
                    }
                }
            }

            return true;
        }
    }

    private function createCrown(ChunkManager $level, Vector3 $pos, int $i1): void
    {
        for ($j = -2; $j <= 0; ++$j) {
            $this->growLeavesLayerStrict($level, $pos->up($j), $i1 + 1 - $j);
        }
    }

    private function placeVine(ChunkManager $level, Random $random, Vector3 $pos, int $meta): void
    {
        if ($random->nextBoundedInt(3) > 0 && $level->getBlockIdAt($pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ()) === 0) {
            $this->setBlockAndNotifyAdequately($level, $pos, Block::get(Block::VINE, $meta));
        }
    }

}
