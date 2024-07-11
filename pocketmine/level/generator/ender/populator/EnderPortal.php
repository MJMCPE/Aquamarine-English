<?php

namespace pocketmine\level\generator\ender\populator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\populator\Populator;
use pocketmine\utils\Random;
use pocketmine\level\generator\Generator;
use pocketmine\level\generator\ender\Ender;

class EnderPortal extends Populator {

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random, Generator $generator): void{
		$x = Ender::CENTER_X;
		$z = Ender::CENTER_Z;
		if($level->getChunk($x + 2 >> 4, $z + 2 >> 4) === null){
			return;
		}
		if($level->getChunk($x + 2 >> 4, $z - 2 >> 4) === null){
			return;
		}
		if($level->getChunk($x - 2 >> 4, $z + 2 >> 4) === null){
			return;
		}
		if($level->getChunk($x - 2 >> 4, $z - 2 >> 4) === null){
			return;
		}
		$y = $this->getHighestBlockAt($level, $x, $z);
		if(in_array($level->getBlockIdAt($x, $y, $z), [Block::BEDROCK, Block::DRAGON_EGG])){
			return;
		}

		$level->setBlockIdAt($x, $y, $z, Block::BEDROCK);
		$level->setBlockIdAt($x + 1, $y, $z, Block::BEDROCK);
		$level->setBlockIdAt($x + 2, $y, $z, Block::BEDROCK);
		$level->setBlockIdAt($x - 1, $y, $z, Block::BEDROCK);
		$level->setBlockIdAt($x - 2, $y, $z, Block::BEDROCK);
		$level->setBlockIdAt($x, $y, $z + 1, Block::BEDROCK);
		$level->setBlockIdAt($x, $y, $z + 2, Block::BEDROCK);
		$level->setBlockIdAt($x, $y, $z - 1, Block::BEDROCK);
		$level->setBlockIdAt($x, $y, $z - 2, Block::BEDROCK);
		$level->setBlockIdAt($x + 1, $y, $z + 1, Block::BEDROCK);
		$level->setBlockIdAt($x - 1, $y, $z - 1, Block::BEDROCK);
		$level->setBlockIdAt($x + 1, $y, $z - 1, Block::BEDROCK);
		$level->setBlockIdAt($x - 1, $y, $z + 1, Block::BEDROCK);
		$level->setBlockIdAt($x + 2, $y, $z + 1, Block::BEDROCK);
		$level->setBlockIdAt($x + 2, $y, $z - 1, Block::BEDROCK);
		$level->setBlockIdAt($x - 2, $y, $z - 1, Block::BEDROCK);
		$level->setBlockIdAt($x - 2, $y, $z + 1, Block::BEDROCK);
		$level->setBlockIdAt($x + 1, $y, $z + 2, Block::BEDROCK);
		$level->setBlockIdAt($x - 1, $y, $z + 2, Block::BEDROCK);
		$level->setBlockIdAt($x - 1, $y, $z - 2, Block::BEDROCK);
		$level->setBlockIdAt($x + 1, $y, $z - 2, Block::BEDROCK);
		$level->setBlockIdAt($x + 3, $y + 1, $z, Block::BEDROCK);
		$level->setBlockIdAt($x + 3, $y + 1, $z + 1, Block::BEDROCK);
		$level->setBlockIdAt($x + 3, $y + 1, $z - 1, Block::BEDROCK);
		$level->setBlockIdAt($x - 3, $y + 1, $z, Block::BEDROCK);
		$level->setBlockIdAt($x - 3, $y + 1, $z - 1, Block::BEDROCK);
		$level->setBlockIdAt($x - 3, $y + 1, $z + 1, Block::BEDROCK);
		$level->setBlockIdAt($x, $y + 1, $z + 3, Block::BEDROCK);
		$level->setBlockIdAt($x + 1, $y + 1, $z + 3, Block::BEDROCK);
		$level->setBlockIdAt($x - 1, $y + 1, $z + 3, Block::BEDROCK);
		$level->setBlockIdAt($x, $y + 1, $z - 3, Block::BEDROCK);
		$level->setBlockIdAt($x - 1, $y + 1, $z - 3, Block::BEDROCK);
		$level->setBlockIdAt($x + 1, $y + 1, $z - 3, Block::BEDROCK);
		$level->setBlockIdAt($x + 2, $y + 1, $z + 2, Block::BEDROCK);
		$level->setBlockIdAt($x + 2, $y + 1, $z - 2, Block::BEDROCK);
		$level->setBlockIdAt($x - 2, $y + 1, $z + 2, Block::BEDROCK);
		$level->setBlockIdAt($x - 2, $y + 1, $z - 2, Block::BEDROCK);
		$level->setBlockIdAt($x, $y + 1, $z, Block::BEDROCK);
		$level->setBlockIdAt($x, $y + 2, $z, Block::BEDROCK);
		$level->setBlockIdAt($x, $y + 3, $z, Block::BEDROCK);
		$level->setBlockIdAt($x, $y + 4, $z, Block::BEDROCK);
		$this->cleanPortal($level, $x, $y, $z);

		$y += 3;
		$level->setBlockIdAt($x + 1, $y, $z, Block::TORCH);
		$level->setBlockDataAt($x + 1, $y, $z, 1);
		$level->setBlockIdAt($x - 1, $y, $z, Block::TORCH);
		$level->setBlockDataAt($x - 1, $y, $z, 2);
		$level->setBlockIdAt($x, $y, $z + 1, Block::TORCH);
		$level->setBlockDataAt($x, $y, $z + 1, 3);
		$level->setBlockIdAt($x, $y, $z - 1, Block::TORCH);
		$level->setBlockDataAt($x, $y, $z - 1, 4);
	}

	public function cleanPortal(ChunkManager $level, int $x, int $y, int $z): void{
		$y++;
		$level->setBlockIdAt($x + 1, $y, $z, Block::END_PORTAL);
		$level->setBlockIdAt($x + 2, $y, $z, Block::END_PORTAL);
		$level->setBlockIdAt($x - 1, $y, $z, Block::END_PORTAL);
		$level->setBlockIdAt($x - 2, $y, $z, Block::END_PORTAL);
		$level->setBlockIdAt($x, $y, $z + 1, Block::END_PORTAL);
		$level->setBlockIdAt($x, $y, $z + 2, Block::END_PORTAL);
		$level->setBlockIdAt($x, $y, $z - 1, Block::END_PORTAL);
		$level->setBlockIdAt($x, $y, $z - 2, Block::END_PORTAL);
		$level->setBlockIdAt($x + 1, $y, $z + 1, Block::END_PORTAL);
		$level->setBlockIdAt($x - 1, $y, $z - 1, Block::END_PORTAL);
		$level->setBlockIdAt($x + 1, $y, $z - 1, Block::END_PORTAL);
		$level->setBlockIdAt($x - 1, $y, $z + 1, Block::END_PORTAL);
		$level->setBlockIdAt($x + 2, $y, $z + 1, Block::END_PORTAL);
		$level->setBlockIdAt($x + 2, $y, $z - 1, Block::END_PORTAL);
		$level->setBlockIdAt($x - 2, $y, $z - 1, Block::END_PORTAL);
		$level->setBlockIdAt($x - 2, $y, $z + 1, Block::END_PORTAL);
		$level->setBlockIdAt($x + 1, $y, $z + 2, Block::END_PORTAL);
		$level->setBlockIdAt($x - 1, $y, $z + 2, Block::END_PORTAL);
		$level->setBlockIdAt($x - 1, $y, $z - 2, Block::END_PORTAL);
		$level->setBlockIdAt($x + 1, $y, $z - 2, Block::END_PORTAL);
	}

	private function getHighestBlockAt(ChunkManager $level, int $x, int $z): int{
		for($y = 40, $maxY = 128; $y <= $maxY; ++$y){
			if($level->getBlockIdAt($x, $y + 1, $z) === Block::AIR){
				return $y;
			}
		}
		return $y;
	}
}
