<?php

/*
 *
 *  ____			_		_   __  __ _				  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___	  |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|	 |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\BlockIds;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\{Player, Server};
use pocketmine\nbt\tag\{CompoundTag, ListTag, FloatTag, DoubleTag};
use pocketmine\entity\{Entity, EnderCrystal as EnderCrystalEntity};

class EnderCrystal extends Item {

	/**
	 * EnderCrystal constructor.
	 *
	 * @param int $meta
	 * @param int $count
	 */

	public function __construct($meta = 0, $count = 1){
		parent::__construct(Item::END_CRYSTAL, $meta, $count, "Ender Crystal");
	}

	/**
	 * @return int
	 */
	public function getMaxStackSize(): int{
		return 64;
	}

	/**
	 * @return bool
	 */

	public function canBeActivated(){
		return true;
	}

	/**
	 * @param Level	$level
	 * @param Player $player
	 * @param Block	$block
	 * @param Block	$target
	 * @param				$face
	 * @param				$fx
	 * @param				$fy
	 * @param				$fz
	 *
	 * @return bool
	 */
	public function onActivate(Level $level, Player $player, Block $block, Block $target, $face, $fx, $fy, $fz){
		if(!in_array($target->getId(), [Block::OBSIDIAN, Block::BEDROCK])){
			return false;
		}

		$nbt = new CompoundTag();
		$nbt->Pos = new ListTag("Pos", [
			new DoubleTag("", $target->getX() + 0.5),
			new DoubleTag("", $target->getY() + 1),
			new DoubleTag("", $target->getZ() + 0.5)
		]);
		$nbt->Motion = new ListTag("Motion", [
			new DoubleTag("", 0),
			new DoubleTag("", 0),
			new DoubleTag("", 0)
		]);
		$nbt->Rotation = new ListTag("Rotation", [
			new FloatTag("", 0),
			new FloatTag("", 0)
		]);

		$entity = new EnderCrystalEntity($level, $nbt);
		if(count($level->getCollidingEntities($entity->getBoundingBox())) > 1){
			$entity->close();
			return false;
		}
		if($entity->isInsideOfSolid()){
			$entity->close();
			return false;
		}

		$this->pop();
		$entity->spawnToAll();
		//TODO: implement dragon spawn restoring all the towers, etc.
		/*if($level->getDimension() === Level::DIMENSION_END){
			$respawnDragon = false;
			$portalFound = false;
			for($y = 100; $y > 40; $y--){
				if($level->getBlockAt(0, $y, 0)->getId() === BlockIds::BEDROCK){
					$portalFound = true;
					break;
				}
			}
			$requiredPositions = [
				new Vector3(0.5, $y - 3, 3.5),
				new Vector3(3.5, $y - 3, 0.5),
				new Vector3(-2.5, $y - 3, 0.5),
				new Vector3(0.5, $y - 3, -2.5)
			];
			foreach($level->getEntities() as $entity){
				if($entity instanceof EnderCrystalEntity){
					foreach($requiredPositions as $key => $pos){
						if($entity->distance($pos) < 0.1){
							unset($requiredPositions[$key]);
							if(count($requiredPositions) === 0){
								$respawnDragon = true;
								break;
							}
						}
					}
				}
			}
		}*/
		return true;
	}
}
