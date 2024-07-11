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

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\populator\Populator;
use pocketmine\level\generator\Generator;
use pocketmine\utils\Random;

class BedrockPopulator extends Populator
{

    /**
     * @param ChunkManager $level
     * @param int $chunkX
     * @param int $chunkZ
     * @param Random $random
     */
    public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random, Generator $generator): void{
        $chunk = $level->getChunk($chunkX, $chunkZ);
        for ($x = 0; $x < 16; $x++) {
            for ($z = 0; $z < 16; $z++) {
                $chunk->setBlockId($x, 0, $z, Block::BEDROCK);
                for ($i = 1; $i < 5; $i++) {
                    if ($random->nextBoundedInt($i) === 0) { //decreasing amount
                        $chunk->setBlockId($x, $i, $z, Block::BEDROCK);
                    }
                }
            }
        }
    }
}
