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
use pocketmine\level\generator\normal\biome\type\CoveredBiome;
use pocketmine\level\generator\normal\math\CustomRandom;
use pocketmine\level\generator\normal\populator\helper\PopulatorHelpers;
use pocketmine\level\generator\normal\object\Dungeon;
use pocketmine\level\generator\populator\Populator;
use pocketmine\block\Block;
use pocketmine\tile\Tile;
use pocketmine\math\Vector2;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\utils\Random;

class DungeonPopulator extends Populator{

  private $random;

  public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random): void{
		if($random->nextRange(0, 10) === 1){
			$dungeon = new Dungeon($level, $chunkX, $chunkZ, $random);
			$dungeon->placeObject();
		}
	}

  /*public function populateCount(ChunkManager $level, int $chunkX, int $chunkZ, Random $random): void{
    $chunk = $level->getChunk($chunkX, $chunkZ);
    $x = 0;
    $z = 0;
    $y = mt_rand(30, 140);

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
    $chunk->asyncBlocks[] = [
      "x" => $x,
      "y" => $ymin + 1,
      "z" => $z,
      "chunkX" => $chunkX,
      "chunkZ" => $chunkZ,
      "id" => Tile::MOB_SPAWNER,
      "blockId" => Block::MONSTER_SPAWNER,
      "EntityId" => $mobs[array_rand($mobs)],
    ];
    //chest
    if(mt_rand(0, 2) === 1){
      $pos = $this->getRandomCoordForChest($xmax, $xmin, $zmax, $zmin);
      $chunk->asyncBlocks[] = [
        "x" => $pos->x,
        "y" => $ymin + 1,
        "z" => $pos->y, //vector2 doesn't have z but there is no point using Vector3
        "chunkX" => $chunkX,
        "chunkZ" => $chunkZ,
        "id" => Tile::CHEST,
        "blockId" => Block::CHEST,
      ];
    }

    $pos = $this->getRandomCoordForChest($xmax, $xmin, $zmax, $zmin);
    $chunk->asyncBlocks[] = [
      "x" => $pos->x,
      "y" => $ymin + 1,
      "z" => $pos->y, //vector2 doesn't have z but there is no point using Vector3
      "chunkX" => $chunkX,
      "chunkZ" => $chunkZ,
      "id" => Tile::CHEST,
      "blockId" => Block::CHEST,
    ];
  }

  public function getRandomCoordForChest(int $xmax, int $xmin, int $zmax, int $zmin): Vector2{
    //if(mt_rand(0, 1) === 1){
      return new Vector2(mt_rand($xmin + 1, $xmax - 1), mt_rand($zmin + 1, $zmax - 1));
    //}
    //return new Vector2(mt_rand($zmin + 1, $zmax - 1), mt_rand($xmin + 1, $xmax - 1));
  }

  protected function getHighestWorkableBlock(ChunkManager $level, int $x, int $z, Chunk $chunk) {
    $y = 0;
      //start at 254 because we add one afterwards
      for ($y = 254; $y >= 0; --$y) {
          if (!PopulatorHelpers::isNonSolid($chunk->getBlockId($x, $y, $z))) {
              break;
          }
      }

      return $y === 0 ? -1 : ++$y;
  }*/
}
