<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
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

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\Player;

class DoublePlant extends Flowable{
	const BITFLAG_TOP = 0x08;
	const BITFLAG_BOTTOM = 0x07;

	protected int $id = self::DOUBLE_PLANT;

	const SUNFLOWER = 0;
	const LILAC = 1;
	const DOUBLE_TALLGRASS = 2;
	const LARGE_FERN = 3;
	const ROSE_BUSH = 4;
	const PEONY = 5;

	/**
	 * DoublePlant constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	/**
	 * @return bool
	 */
	public function canBeReplaced(): bool{
		return $this->meta === 2 or $this->meta === 3; //grass or fern
	}

	/**
	 * @return string
	 */
	public function getName() : string{
		$names = [
			0 => "Sunflower",
			1 => "Lilac",
			2 => "Double Tallgrass",
			3 => "Large Fern",
			4 => "Rose Bush",
			5 => "Peony"
		];
		return $names[$this->meta & self::BITFLAG_BOTTOM] ?? "";
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$id = $block->getSide(Vector3::SIDE_DOWN)->getId();
		if(($id === Block::GRASS or $id === Block::DIRT) and $block->getSide(Vector3::SIDE_UP)->canBeReplaced()){
			$this->getLevel()->setBlock($block, Block::get($this->id, $this->meta & self::BITFLAG_BOTTOM), false, false);
			$this->getLevel()->setBlock($block->getSide(Vector3::SIDE_UP), Block::get($this->id, $this->meta | self::BITFLAG_TOP));
			return true;
		}
		return false;
	}

	public function isValidHalfPlant(): bool{
		if($this->isTop()){
			$other = $this->getSide(Vector3::SIDE_DOWN);
		}else{
			$other = $this->getSide(Vector3::SIDE_UP);
		}
		if($this->getId() !== $other->getId()){
			return false;
		}
		return (($this->isTop() and !$other->isTop()) or (!$this->isTop() and $other->isTop()));
	}

	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_NORMAL){
			$down = $this->getSide(Vector3::SIDE_DOWN);
			if(!$this->isValidHalfPlant() or (!$this->isTop() and $down->isTransparent())){
				$this->getLevel()->useBreakOn($this);
				return Level::BLOCK_UPDATE_NORMAL;
			}
		}
		return false;
	}

	public function isTop(): bool{
		if(($this->meta & self::BITFLAG_TOP) === 0){
			return false;
		}
		return true;
	}

	public function onBreak(Item $item = null){
		parent::onBreak($item);
		if($this->isTop()){
			$this->getLevel()->setBlock($this->getSide(Vector3::SIDE_DOWN), Block::get(Block::AIR));
		}else{
			$this->getLevel()->setBlock($this->getSide(Vector3::SIDE_UP), Block::get(Block::AIR));
		}
		return true;
	}

	public function getDrops(Item $item = null): array{
		$actualMeta = $this->meta & self::BITFLAG_BOTTOM;
		if($actualMeta === 2){
			if($item === null or !$item->isShears()){
				if(mt_rand(0, 24) === 0){
					return [Item::get(Item::SEEDS, 0, 1)];
				}
				return [];
			}
		}elseif($actualMeta === 3){
			if($item === null or !$item->isShears()){
				return [];
			}
		}

		return [Item::get($this->getId(), $actualMeta, 1)];
	}

	public function getAffectedBlocks() : array{
		if($this->isValidHalfPlant()){
			return [$this, $this->getSide(($this->meta & self::BITFLAG_TOP) !== 0 ? Vector3::SIDE_DOWN : Vector3::SIDE_UP)];
		}

		return parent::getAffectedBlocks();
	}
}
