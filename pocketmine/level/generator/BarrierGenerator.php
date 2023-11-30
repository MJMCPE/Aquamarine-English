<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

namespace pocketmine\level\generator;

use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;

class BarrierGenerator extends Generator {

	private ChunkManager $level;
	private Random $random;
	private array $options;
	private ?Chunk $cachedChunk = null;

	public function getSettings(): array{
		return [];
	}

	public function getName(): string{
		return "Barrier";
	}

	public function __construct(array $settings = []){
		$this->options = $settings;
	}

	public function init(ChunkManager $level, Random $random){
		$this->level = $level;
		$this->random = $random;
	}

	public function generateChunk($chunkX, $chunkZ): void{
		if($this->cachedChunk === null){
			$chunk = $this->level->getChunk($chunkX, $chunkZ);
			$chunk->setGenerated();

			for($x = 0; $x < 16; ++$x){
				for($z = 0; $z < 16; ++$z){
					$chunk->setBiomeId($x, $z, 1);
					for($y = 0; $y < 256; ++$y){
						$chunk->setBlockId($x, $y, $z, Block::INVISIBLE_BEDROCK);
					}
				}
			}

			$this->cachedChunk = clone $chunk;
		}

		$chunk = clone $this->cachedChunk;
		$chunk->setX($chunkX);
		$chunk->setZ($chunkZ);
		$this->level->setChunk($chunkX, $chunkZ, $chunk);
	}

	public function populateChunk($chunkX, $chunkZ){}

	public static function getSpawn(): Vector3{
		return new Vector3(0, 90, 0);
	}
}
