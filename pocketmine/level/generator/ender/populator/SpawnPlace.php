<?php

namespace pocketmine\level\generator\ender\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use pocketmine\level\generator\ender\Ender;
use pocketmine\level\generator\Generator;

class SpawnPlace extends Populator {

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random, Generator $generator): void{
		$pos = Ender::getSpawn();
		$x = $pos->getFloorX();
    $y = $pos->getFloorY() - 1;
    $z = $pos->getFloorZ();

    for($xx = $x - 2; $xx < $x + 3; $xx++){
      for($zz = $z - 2; $zz < $z + 3; $zz++) {
        $level->setBlockIdAt($xx, $y - 1, $zz, Block::OBSIDIAN);
        for($yy = $y; $yy < $y + 4; $yy++){
          $level->setBlockIdAt($xx, $yy, $zz, Block::AIR);
        }
      }
    }
	}

	private function getWorkableBlockAt(ChunkManager $level, int $x, int $z): int{
		for($y = 40, $maxY = 128; $y <= $maxY; ++$y){
			if($level->getBlockIdAt($x, $y, $z) === Block::AIR){
				return $y;
			}
		}
		return $y;
	}
}
