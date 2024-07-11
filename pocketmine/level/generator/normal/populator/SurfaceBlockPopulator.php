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

namespace pocketmine\level\generator\normal\populator;

use pocketmine\level\generator\normal\populator\helper\PopulatorHelpers;
use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\level\generator\populator\Populator;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

abstract class SurfaceBlockPopulator extends PopulatorCount {

	protected function populateCount(ChunkManager $level, int $chunkX, int $chunkZ, Random $random) : void {
		$chunk = $level->getChunk($chunkX, $chunkZ);
        $x = $random->nextBoundedInt(16);
        $z = $random->nextBoundedInt(16);
        $y = $this->getHighestWorkableBlock($level, $x, $z, $chunk);
        if ($y > 0 && $this->canStay($x, $y, $z, $chunk)) {
            $this->placeBlock($x, $y, $z, $this->getBlockId($x, $z, $random, $chunk), $chunk, $random);
        }
    }

    protected abstract function canStay(int $x, int $y, int $z, Chunk $chunk) : bool;

    protected abstract function getBlockId(int $x, int $z, Random $random, Chunk $chunk) : int;

    protected function getHighestWorkableBlock(ChunkManager $level, int $x, int $z, Chunk $chunk) {
  		$y = 0;
        //start at 254 because we add one afterwards
        for ($y = 254; $y >= 0; --$y) {
            if (!PopulatorHelpers::isNonSolid($chunk->getBlockId($x, $y, $z))) {
                break;
            }
        }

        return $y === 0 ? -1 : ++$y;
    }

    protected function placeBlock(int $x, int $y, int $z, int $id, Chunk $chunk, Random $random) : void {
        $chunk->setBlock($x, $y, $z, $id);
    }

}
