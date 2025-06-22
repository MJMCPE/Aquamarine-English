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
use pocketmine\level\generator\Generator;
use pocketmine\level\Level;
use pocketmine\thread\ThreadSafeClosure;
use pocketmine\nbt\tag\{CompoundTag, IntTag, StringTag};
use pocketmine\block\Block;
use pocketmine\level\ChunkManager;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\level\format\Chunk;
use pocketmine\tile\Tile;
use pocketmine\item\Item;

class Dungeon{

	protected ChunkManager $level;
	protected int $chunkX;
	protected int $chunkZ;
	protected Random $random;
	protected Generator $generator;

	public function __construct(ChunkManager $level, int $chunkX, int $chunkZ, Random $random, Generator $generator){
		$this->level = $level;
		$this->chunkX = $chunkX;
		$this->chunkZ = $chunkZ;
		$this->random = $random;
		$this->generator = $generator;
	}

	public function placeObject(): void{
		$chunk = $this->level->getChunk($this->chunkX, $this->chunkZ);
		if($chunk === null) {
			return;
		}
		$x = 0;
		$z = 0;
		$y = mt_rand(4, $this->getHighestWorkableBlock($chunk, $x, $z) - 15);
		if($y < 1) $y = mt_rand(2, 10);
		$variations = [[8, 10], [10, 8], [8, 8], [10, 10]];
		$variation = $variations[array_rand($variations)];
		$xmin = $x;
		$xmax = $x + $variation[0];
		$ymin = $y;
		$ymax = $y + mt_rand(4, 6);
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

		$levelX = ($this->chunkX << 4) + $x;
		$levelY = $ymin + 1;
		$levelZ = ($this->chunkZ << 4) + $z;

		$chunk->setBlockId($x, $levelY, $z, Block::MONSTER_SPAWNER);

		$this->generator->addClosure(new ThreadSafeClosure(function($level) use ($levelX, $levelY, $levelZ){
			$mobs = [34, 35, 32];
			$entityId = $mobs[array_rand($mobs)];
			Tile::createTile(Tile::MOB_SPAWNER, $level, new CompoundTag("", [
				new StringTag("id", Tile::MOB_SPAWNER),
				new IntTag("x", (int) $levelX),
				new IntTag("y", (int) $levelY),
				new IntTag("z", (int) $levelZ),
				new IntTag("EntityId", $entityId)
			]));
		}));

		//chests
		$chests = mt_rand(0, 10) === 0 ? 1 : 2;
		for($i = 0; $i < $chests; $i++){
			$xSide = [$x - ($variation[0] / 2 - 1), $x + ($variation[0] / 2 - 1)];
			$zSide = [$z - ($variation[1] / 2 - 1), $z + ($variation[1] / 2 - 1)];
			$xx = round($xSide[array_rand($xSide)]);
			$zz = round($zSide[array_rand($zSide)]);
			$levelX = ($this->chunkX << 4) + $xx;
			$levelZ = ($this->chunkZ << 4) + $zz;
			$this->generator->addClosure(new ThreadSafeClosure(function(Level $level) use ($levelX, $levelY, $levelZ){
				$chest = Tile::createTile(Tile::CHEST, $level, new CompoundTag("", [
					new StringTag("id", Tile::CHEST),
					new IntTag("x", (int) $levelX),
					new IntTag("y", (int) $levelY),
					new IntTag("z", (int) $levelZ)
				]));
				for($i = 0; $i < 20; $i++){
					$items = [
						264, 264,
						265, 265, 265,
						266, 266, 266,
						297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297, 297,
						322, 322,
						466,
						444,
						334, 334, 334, 334, 334, 334, 334, 334, 334, 334,
						421, 421, 421,
						289, 289, 289, 289, 289, 289, 289, 289,
						325, 325, 325, 325, 325, 325, 325, 325, 325, 325, 325, 325,
						296, 296, 296, 296, 296, 296, 296, 296, 296, 296, 296, 296, 296, 296, 296, 296,
						352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352, 352,
						367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367, 367,
						263, 263, 263, 263, 263, 263, 263, 263, 263, 263
					];
					$item = array_rand($items);
					$chest->getInventory()->setItem(mt_rand(0, 27), Item::get($items[$item], 0, 1));
				}
			}));
			$chunk->setBlockId($xx, $levelY, $zz, Block::CHEST);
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
