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
use pocketmine\item\Tool;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\Player;

class ChorusPlant extends Transparent{

	protected int $id = self::CHORUS_PLANT;

	/**
	 * ChorusPlant constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	/**
	 * @return float
	 */
	public function getHardness(): float{
		return 0.4;
	}

	/**
	 * @return int
	 */
	public function getToolType(): int{
		return Tool::TYPE_AXE;
	}

	/**
	 * @return string
	 */
	public function getName() : string{
		return "Chorus Plant";
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$this->getLevel()->setBlock($this, $this, true, true);
	}

	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_NORMAL){
			$sides = [
				Vector3::SIDE_EAST,
				Vector3::SIDE_WEST,
				Vector3::SIDE_SOUTH,
				Vector3::SIDE_NORTH
			];
			$found = false;
			foreach($sides as $side){
				if($this->getSide($side)->getId() === Block::CHORUS_PLANT){
					$found = true;
					break;
				}
			}
			if((!$found and !in_array($this->getSide(Vector3::SIDE_DOWN)->getId(), [Block::END_STONE, Block::CHORUS_PLANT])) or ($found and $this->getSide(Vector3::SIDE_DOWN)->getId() !== Block::CHORUS_PLANT)){
				$item = Item::get(Item::AIR);
				$this->getLevel()->useBreakOn($this, $item, null, true);
			}

			return Level::BLOCK_UPDATE_NORMAL;
		}

		return false;
	}

	public function getDrops(Item $item = null) : array{
		return [];
	}
}
