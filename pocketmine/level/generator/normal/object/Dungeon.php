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

use pocketmine\level\generator\normal\populator\helper\PopulatorHelpers;
use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\level\format\Chunk;
use pocketmine\tile\Tile;

class Dungeon{

	protected ChunkManager $level;
	protected int $chunkX;
	protected int $chunkZ;
	protected Random $random;

	public function __construct(ChunkManager $level, int $chunkX, int $chunkZ, Random $random){
		$this->level = $level;
		$this->chunkX = $chunkX;
		$this->chunkZ = $chunkZ;
		$this->random = $random;
	}

	public function placeObject(): void{
		$chunk = $this->level->getChunk($this->chunkX, $this->chunkZ);
		if($chunk === null) {
			return;
		}
    $x = 0;
    $z = 0;
    $y = mt_rand(4, $this->getHighestWorkableBlock($chunk, $x, $z) - 15);
    $variations = [[8, 10], [10, 8], [8, 8], [10, 10]];
    $variation = $variations[array_rand($variations)];
    $xmin = $x;
		$xmax = $x + $variation[0];
		$ymin = $y;
		$ymax = $y + mt_rand(4, 5);
		$zmin = $z;
		$zmax = $z + $variation[1];
    //walls
		for($xx = $xmin; $xx <= $xmax; $xx++){
			for($yy = $ymin; $yy <= $ymax; $yy++){
				for($zz = $zmin; $zz <= $zmax; $zz++){
          $chunk->setBlockId($xx, $yy, $zz, mt_rand(0, 100) > 25 ? Block::COBBLESTONE : Block::MOSS_STONE);
				}
			}
		}
    //empty the room
		for($xx = $xmin + 1; $xx <= $xmax - 1; $xx++){
			for($yy = $ymin + 1; $yy <= $ymax - 1; $yy++){
				for($zz = $zmin + 1; $zz <= $zmax - 1; $zz++){
					$chunk->setBlockId($xx, $yy, $zz, Block::AIR);
				}
			}
		}
    //spawner
    $x = round($xmax - (($xmax - $xmin) / 2));
    $z = round($zmax - (($zmax - $zmin) / 2));
    $mobs = [34, 35, 32];
    $chunk->placeTiles[] = [
      "x" => $x,
      "y" => $ymin + 1,
      "z" => $z,
      "chunkX" => $this->chunkX,
      "chunkZ" => $this->chunkZ,
      "id" => Tile::MOB_SPAWNER,
      "EntityId" => $mobs[array_rand($mobs)],
    ];
		$chunk->setBlockId($x, $ymin + 1, $z, Block::MONSTER_SPAWNER);
    //chests
		$chests = mt_rand(1, 2);
		for($i = 0; $i < $chests; $i++){
			$xSide = [$x - ($variation[0] / 2 - 1), $x + ($variation[0] / 2 - 1)];
			$zSide = [$z - ($variation[1] / 2 - 1), $z + ($variation[1] / 2 - 1)];
			$xx = $xSide[array_rand($xSide)];
			$zz = $zSide[array_rand($zSide)];
			$chunk->placeTiles[] = [
	      "x" => $xx,
	      "y" => $ymin + 1,
	      "z" => $zz,
	      "chunkX" => $this->chunkX,
	      "chunkZ" => $this->chunkZ,
	      "id" => Tile::CHEST,
	    ];
			$chunk->setBlockId($xx, $ymin + 1, $zz, Block::CHEST);
		}
	}

	protected function getHighestWorkableBlock(Chunk $chunk, int $x, int $z): int{
		$y = 0;
		for ($y = 254; $y >= 0; --$y) {
			$block = $chunk->getBlockId($x, $y, $z);
			if($block !== Block::STILL_WATER and $block !== Block::WATER and $block !== Block::AIR and $block !== Block::LEAVES and $block !== Block::LEAVES2 and $block !== Block::SNOW_LAYER){
				break;
			}
		}
		return $y === 0 ? -1 : ++$y;
	}
}
