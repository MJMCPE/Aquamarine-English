<?php

namespace pocketmine\level\generator\ender\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use pocketmine\level\generator\Generator;

class EndGateway extends Populator{

  public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random, Generator $generator): void{
    if(pow($chunkX, 2) + pow($chunkZ, 2) <= 4096){
      return;
    }

		if($random->nextBoundedInt(40) === 0){
      $baseX = ($chunkX << 4) + $random->nextBoundedInt(16) + 8;
      $baseZ = ($chunkZ << 4) + $random->nextBoundedInt(16) + 8;
      $baseY = $this->getHighestWorkableBlock($level, $baseX, $baseZ);
			if($baseY === -1){
				return;
			}
      $baseY += 3 + $random->nextBoundedInt(7);
      if($baseY < 128){
        for($yOffset = -2; $yOffset <= 2; $yOffset++){
          for($xOffset = -1; $xOffset <= 1; $xOffset++){
            for($zOffset = -1; $zOffset <= 1; $zOffset++){
              $x = $baseX + $xOffset;
              $y = $baseY + $yOffset;
              $z = $baseZ + $zOffset;
              $xCenter = $x === $baseX;
              $yCenter = $y === $baseY;
              $zCenter = $z === $baseZ;
              $center = abs($yOffset) == 2;

              if($xCenter and $yCenter and $zCenter){
                $level->setBlockIdAt($x, $y, $z, Block::END_GATEWAY);
              }elseif($yCenter){
                $level->setBlockIdAt($x, $y, $z, Block::AIR);
              }elseif($center and $xCenter and $zCenter){
                $level->setBlockIdAt($x, $y, $z, Block::BEDROCK);
              }elseif(($xCenter or $zCenter) and !$center){
                $level->setBlockIdAt($x, $y, $z, Block::BEDROCK);
              }else{
                $level->setBlockIdAt($x, $y, $z, Block::AIR);
              }
            }
          }
        }
      }
    }
  }

	private function getHighestWorkableBlock(ChunkManager $level, int $x, int $z): int{
		for($y = 128; $y > 0; --$y){
			if($level->getBlockIdAt($x, $y, $z) !== Block::AIR){
				return $y + 1;
			}
		}
		return -1;
	}
}
