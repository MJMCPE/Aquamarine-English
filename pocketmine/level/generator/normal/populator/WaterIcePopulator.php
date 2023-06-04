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

use pocketmine\level\generator\biome\Biome;
use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use pocketmine\level\generator\Generator;

class WaterIcePopulator extends Populator {

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random, Generator $generator): void{
		$chunk = $level->getChunk($chunkX, $chunkZ);
        for ($x = 0; $x < 16; $x++) {
            for ($z = 0; $z < 16; $z++) {
                $biome = Biome::getBiome($chunk->getBiomeId($x, $z));
                if ($biome->isFreezing()) {
                    $topBlock = $chunk->getHighestBlockAt($x, $z);
                    if (in_array($chunk->getBlockId($x, $topBlock, $z), [Block::STILL_WATER, Block::WATER])){
                        $chunk->setBlockId($x, $topBlock, $z, Block::ICE);
                    }
                }
            }
        }
    }

}
