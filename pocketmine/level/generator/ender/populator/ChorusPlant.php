<?php

namespace pocketmine\level\generator\ender\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use pocketmine\level\generator\ender\Ender;

class ChorusPlant extends Populator{

	private Ender $end;

	public function __construct(Ender $end){
		$this->end = $end;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random): void{
		if(pow($chunkX, 2) + pow($chunkZ, 2) <= 4096){
			return;
		}

		$chunk = $level->getChunk($chunkX, $chunkZ);
		for ($i = 0; $i < $random->nextBoundedInt(5); ++$i) {
			$x = ($chunkX << 4) + $random->nextBoundedInt(16) + 8;
			$z = ($chunkZ << 4) + $random->nextBoundedInt(16) + 8;
			$y = $this->getHighestWorkableBlock($level, $x, $z, $chunk);
			if ($y > 0 and $level->getBlockIdAt($x, $y, $z) === Block::AIR and $level->getBlockIdAt($x, $y - 1, $z) === Block::END_STONE) {
				$this->generate($level, $x, $y, $z, 8, $random);
			}
		}
	}

	private function generate(ChunkManager $level, int $x, int $y, int $z, int $maxDistance, Random $random): void{
		$level->setBlockIdAt($x, $y, $z, Block::CHORUS_PLANT);
		$this->grow($level, $x, $y, $z, $x, $y, $z, $maxDistance, 0, $random);
	}

	private function grow(ChunkManager $level, int $targetX, int $targetY, int $targetZ, int $sourceX, int $sourceY, int $sourceZ, int $maxDistance, int $age, Random $random): void{
		$height = $random->nextBoundedInt(4) + 1;
		if($age === 0){
			++$height;
		}
		for($i = 0; $i < $height; ++$i){
			$y = $targetY + $i + 1;
			if (!$this->canGrow($level, $targetX, $y, $targetZ, -1)){
				return;
			}
			$level->setBlockIdAt($targetX, $y, $targetZ, Block::CHORUS_PLANT);
		}
		$unripe = false;
		if($age < 4){
			$h = $random->nextBoundedInt(4);
			if($age === 0){
				++$h;
			}
			for($i = 0; $i < $h; ++$i){
				$x = $targetX;
				$z = $targetZ;
				$face = $random->nextBoundedInt(3);
				match($face){
					0 => $x += 1,
					1 => $x -= 1,
					2 => $z += 1,
					3 => $z -= 1,
				};
				$y = $targetY + $height;
				if(
					abs($x - $sourceX) < $maxDistance
					and abs($z - $sourceZ) < $maxDistance
					and $level->getBlockIdAt($x, $y, $z) === Block::AIR
					and $level->getBlockIdAt($x, $y - 1, $z) === Block::AIR
					and $this->canGrow($level, $x, $y, $z, $face)
				){
					$unripe = true;
					$level->setBlockIdAt($x, $y, $z, Block::CHORUS_PLANT);
					$this->grow($level, $x, $y, $z, $sourceX, $sourceY, $sourceZ, $maxDistance, $age + 1, $random);
				}
			}
		}
		if (!$unripe) {
			$level->setBlockIdAt($targetX, $targetY + $height, $targetZ, Block::CHORUS_FLOWER, 5);
		}
	}

	private function canGrow(ChunkManager $level, int $x, int $y, int $z, int $face): bool{
		if ($face !== 0 and $level->getBlockIdAt($x - 1, $y, $z) !== Block::AIR){
			return false;
		}
		if ($face !== 1 and $level->getBlockIdAt($x + 1, $y, $z) !== Block::AIR){
			return false;
		}
		if ($face !== 2 and $level->getBlockIdAt($x, $y, $z - 1) !== Block::AIR){
			return false;
		}
		return !($face !== 3 and $level->getBlockIdAt($x, $y, $z + 1) !== Block::AIR);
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
