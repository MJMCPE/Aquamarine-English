<?php

namespace pocketmine\level\generator\ender\populator;

use pocketmine\block\Block;
use pocketmine\entity\Entity;
use pocketmine\entity\EnderCrystal;
use pocketmine\math\Vector3;
use pocketmine\level\ChunkManager;
use pocketmine\level\generator\populator\Populator;
use pocketmine\thread\ThreadSafeClosure;
use pocketmine\utils\Random;
use pocketmine\level\generator\Generator;

class EnderPilar extends Populator{

	private int $centerX;
	private int $centerZ;
	private int $radius;
	private int $height;
	private bool $guarded;

	public function __construct(int $centerX, int $centerZ, int $radius, int $height, bool $guarded){
		$this->centerX = $centerX;
		$this->centerZ = $centerZ;
		$this->radius = $radius;
		$this->height = $height + 15;
		$this->guarded = $guarded;
	}

	public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random, Generator $generator): void{
		if($this->centerX >> 4 !== $chunkX or $this->centerZ >> 4 !== $chunkZ){
			return;
		}
		$this->place($level);

		$centerX = $this->centerX;
		$height = $this->height;
		$centerZ = $this->centerZ;
		$generator->addClosure(new ThreadSafeClosure(function($level) use ($centerX, $height, $centerZ){
			$nbt = Entity::createBaseNBT(new Vector3($centerX + 0.5, $height + 1, $centerZ + 0.5), new Vector3(0, 0, 0), 0, 0);
			$crystal = Entity::createEntity("EnderCrystal", $level, $nbt);
			if($crystal instanceof EnderCrystal){
				$crystal->setShowBottom();
				$crystal->spawnToAll();
			}
		}));
	}

	public function place(ChunkManager $level): void{
		$x = $this->centerX;
		$z = $this->centerZ;
		$height = $this->height;
		$radius = $this->radius;

		for($i = 0; $i < $height; $i++){
			for($j = -$radius; $j <= $radius; $j++){
				for($k = -$radius; $k <= $radius; $k++){
					if($j * $j + $k * $k <= $radius * $radius + 1){
						$level->setBlockIdAt($x + $j, $i, $z + $k, Block::OBSIDIAN);
					}
				}
			}
		}

		if($this->guarded){
			for($i = -2; $i <= 2; ++$i){
				for($j = -2; $j <= 2; ++$j){
					if(abs($i) === 2 or abs($j) === 2){
						for($k = 0; $k < 3; ++$k){
							$level->setBlockIdAt($x + $i, $height + $k, $z + $j, Block::IRON_BARS);
						}
					}
					$level->setBlockIdAt($x + $i, $height + 3, $z + $j, Block::IRON_BARS);
				}
			}
		}

		$level->setBlockIdAt($x, $height, $z, Block::BEDROCK);
		$level->setBlockIdAt($x, $height + 1, $z, Block::FIRE);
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
