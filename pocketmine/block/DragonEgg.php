<?php

/*
 *
 *  _____            _               _____           
 * / ____|          (_)             |  __ \          
 *| |  __  ___ _ __  _ ___ _   _ ___| |__) | __ ___  
 *| | |_ |/ _ \ '_ \| / __| | | / __|  ___/ '__/ _ \ 
 *| |__| |  __/ | | | \__ \ |_| \__ \ |   | | | (_) |
 * \_____|\___|_| |_|_|___/\__, |___/_|   |_|  \___/ 
 *                         __/ |                    
 *                        |___/                     
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author GenisysPro
 * @link https://github.com/GenisysPro/GenisysPro
 *
 *
*/

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\block\Block;
use pocketmine\block\BlockIds;

class DragonEgg extends Fallable {
	protected int $id = self::DRAGON_EGG;

	/**
	 * DragonEgg constructor.
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	/**
	 * @param int $type
	 */
	public function onUpdate($type): void{
		if ($type === Level::BLOCK_UPDATE_TOUCH) {
			$attempts = 0;
			do {
					$x = mt_rand($this->x - 31, $this->x + 31);
					$y = mt_rand($this->y - 5, $this->y + 5) + 5;
					$z = mt_rand($this->z - 31, $this->z + 31);
					for ($i = $y; $i > 0; $i--) {
							$blockBelow = $this->getLevel()->getBlock(new Vector3($x, $i, $z));
							if ($blockBelow->isSolid()) {
									$y = $i + 1;
									break;
							}
					}

					$randomPosition = new Vector3($x, $y, $z);
					$targetBlock = $this->getLevel()->getBlock($randomPosition);
					$isEmpty = $targetBlock->isTransparent() or $targetBlock->getId() === BlockIds::AIR;

					$attempts++;
			} while (!$isEmpty and $attempts < 30);
			if ($isEmpty) {
					$this->getLevel()->setBlock($this, Block::get(BlockIds::AIR), true);
					$this->getLevel()->setBlock($randomPosition, $this, true);
					var_dump("Egg moved to: " . $randomPosition->x . ", " . $randomPosition->y . ", " . $randomPosition->z);
			}
	  }
	}

	/**
	 * @return string
	 */
	public function getName(): string{
		return "Dragon Egg";
	}

	/**
	 * @return int
	 */
	public function getHardness(): float{
		return -1;
	}

	/**
	 * @return int
	 */
	public function getResistance(): float{
		return 18000000;
	}

	/**
	 * @param Item $item
	 *
	 * @return bool
	 */
	public function isBreakable(Item	$item): bool{
		return false;
	}
}
