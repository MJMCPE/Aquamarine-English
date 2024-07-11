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
use pocketmine\level\generator\Generator;
use pocketmine\block\Block;
use pocketmine\tile\Tile;
use pocketmine\math\Vector2;
use pocketmine\level\ChunkManager;
use pocketmine\level\format\Chunk;
use pocketmine\utils\Random;

class DungeonPopulator extends Populator{

  public function populate(ChunkManager $level, int $chunkX, int $chunkZ, Random $random, Generator $generator): void{
		if($random->nextRange(0, 30) === 0){
			$dungeon = new Dungeon($level, $chunkX, $chunkZ, $random, $generator);
			$dungeon->placeObject();
		}
	}
}
