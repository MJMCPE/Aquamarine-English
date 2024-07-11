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
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\Player;
use pocketmine\tile\Skull as SkullTile;
use pocketmine\tile\Tile;

class SkullBlock extends Flowable {

	protected int $id = self::SKULL_BLOCK;

	/**
	 * SkullBlock constructor.
	 *
	 * @param int $meta
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	/**
	 * @return int
	 */
	public function getHardness(): float{
		return 1;
	}

	/**
	 * @return bool
	 */
	public function getName() : string{
		return "Mob Head";
	}

	/**
	 * @return AxisAlignedBB
	 */
	protected function recalculateBoundingBox(){
		//TODO: different bounds depending on attached face (meta)
		return new AxisAlignedBB(
			$this->x + 0.25,
			$this->y,
			$this->z + 0.25,
			$this->x + 0.75,
			$this->y + 0.5,
			$this->z + 0.75
		);
	}

	/**
	 * @param Item        $item
	 * @param Block       $block
	 * @param Block       $target
	 * @param int         $face
	 * @param float       $fx
	 * @param float       $fy
	 * @param float       $fz
	 * @param Player|null $player
	 *
	 * @return bool
	 */
	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		if($face !== 0){
			$this->meta = $face;
			$rot = 0;
			if($face === Vector3::SIDE_UP and $player !== null){
				$rot = floor(($player->yaw * 16 / 360) + 0.5) & 0x0F;
			}
			$this->getLevel()->setBlock($block, $this, true);
			$moveMouth = false;
			if($item->getDamage() === SkullTile::TYPE_DRAGON){
				if(in_array($target->getId(), [Block::REDSTONE_TORCH, Block::REDSTONE_BLOCK])) $moveMouth = true; //Temp-hacking Dragon Head Mouth Move
			}
			$nbt = new CompoundTag("", [
				new StringTag("id", Tile::SKULL),
				new ByteTag("SkullType", $item->getDamage()),
				new ByteTag("Rot", $rot),
				new ByteTag("MouthMoving", (bool) $moveMouth),
				new IntTag("x", (int) $this->x),
				new IntTag("y", (int) $this->y),
				new IntTag("z", (int) $this->z)
			]);
			if($item->hasCustomName()){
				$nbt->CustomName = new StringTag("CustomName", $item->getCustomName());
			}
			Tile::createTile("Skull", $this->getLevel(), $nbt);

			if($item->getDamage() === 1 and $player instanceof Player){
					$level = $player->getLevel();

					//CENTER 1

					if($level->getBlock($target->asVector3()->add(0,-1,0))->getId() == 88 && $level->getBlock($target->asVector3()->add(1,0,0))->getId() == 88 && $level->getBlock($target->asVector3()->add(-1,0,0))->getId() == 88){
							if($level->getBlock($target->asVector3()->add(0, 1,0))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(1,1,0))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(-1,1,0))->getId() == BlockIds::SKULL_BLOCK){
									$level->spawnWither($target->asVector3());
									$level->setBlock($target->asVector3(), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,-1), Block::get(0));
									$level->setBlock($target->asVector3()->add(1,0), Block::get(0));
									$level->setBlock($target->asVector3()->add(-1,0), Block::get(0));

									$level->setBlock($target->asVector3()->add(0,1), Block::get(0));
									$level->setBlock($target->asVector3()->add(1,1), Block::get(0));
									$level->setBlock($target->asVector3()->add(-1,1), Block::get(0));

							}
					}

					//CENTER 2
					if($level->getBlock($target->asVector3()->add(0,-1,0))->getId() == 88 && $level->getBlock($target->asVector3()->add(0,0,1))->getId() == 88 && $level->getBlock($target->asVector3()->add(0,0,-1))->getId() == 88){
							if($level->getBlock($target->asVector3()->add(0, 1,0))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(0,1,1))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(0,1,-1))->getId() == BlockIds::SKULL_BLOCK){
									$level->spawnWither($target->asVector3());
									$level->setBlock($target->asVector3(), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,-1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,0, 1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,0, -1), Block::get(0));

									$level->setBlock($target->asVector3()->add(0,1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,1, 1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,1, -1), Block::get(0));

							}
					}



					if($level->getBlock($target->asVector3()->add(0,-1,0))->getId() == 0 && $level->getBlock($target->asVector3()->add(1,-1,0))->getId() == 88 && $level->getBlock($target->asVector3()->add(2,-1,0))->getId() == 0){
							if($level->getBlock($target->asVector3()->add(0,1,0))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(1,1,0))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(2,1,0))->getId() == BlockIds::SKULL_BLOCK){
									$level->spawnWither($target->asVector3());
									$level->setBlock($target->asVector3(), Block::get(0));
									$level->setBlock($target->asVector3()->add(1,-1), Block::get(0));
									$level->setBlock($target->asVector3()->add(1,0), Block::get(0));
									$level->setBlock($target->asVector3()->add(2,0), Block::get(0));

									$level->setBlock($target->asVector3()->add(0,1), Block::get(0));
									$level->setBlock($target->asVector3()->add(1,1), Block::get(0));
									$level->setBlock($target->asVector3()->add(2,1), Block::get(0));


									return true;
							}
					}

					if($level->getBlock($target->asVector3()->add(0,-1,0))->getId() == 0 && $level->getBlock($target->asVector3()->add(-1,-1,0))->getId() == 88 && $level->getBlock($target->asVector3()->add(-2,-1,0))->getId() == 0){
							if($level->getBlock($target->asVector3()->add(0,1,0))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(-1,1,0))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(-2,1,0))->getId() == BlockIds::SKULL_BLOCK){
									$level->spawnWither($target->asVector3());
									$level->setBlock($target->asVector3(), Block::get(0));
									$level->setBlock($target->asVector3()->add(-1,-1), Block::get(0));
									$level->setBlock($target->asVector3()->add(-1,0), Block::get(0));
									$level->setBlock($target->asVector3()->add(-2,0), Block::get(0));

									$level->setBlock($target->asVector3()->add(0,1), Block::get(0));
									$level->setBlock($target->asVector3()->add(-1,1), Block::get(0));
									$level->setBlock($target->asVector3()->add(-2,1), Block::get(0));
									return true;
							}
					}

					if($level->getBlock($target->asVector3()->add(0,-1,0))->getId() == 0 && $level->getBlock($target->asVector3()->add(0,-1,1))->getId() == 88 && $level->getBlock($target->asVector3()->add(0,-1,2))->getId() == 0){
							if($level->getBlock($target->asVector3()->add(0,1,0))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(0,1,1))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(0,1,2))->getId() == BlockIds::SKULL_BLOCK){
									$level->spawnWither($target->asVector3());
									$level->setBlock($target->asVector3(), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,-1, 1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,0, 1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,0, 2), Block::get(0));

									$level->setBlock($target->asVector3()->add(0,1, 0), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,1, 1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,1,2), Block::get(0));
									return true;
							}
					}

					if($level->getBlock($target->asVector3()->add(0,-1,0))->getId() == 0 && $level->getBlock($target->asVector3()->add(0,-1,-1))->getId() == 88 && $level->getBlock($target->asVector3()->add(0,-1,-2))->getId() == 0){
							if($level->getBlock($target->asVector3()->add(0,1,0))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(0,1,-1))->getId() == BlockIds::SKULL_BLOCK && $level->getBlock($target->asVector3()->add(0,1,-2))->getId() == BlockIds::SKULL_BLOCK){
									$level->spawnWither($target->asVector3());
									$level->setBlock($target->asVector3(), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,-1, -1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,0, -1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,0, -2), Block::get(0));

									$level->setBlock($target->asVector3()->add(0,1, 0), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,1, -1), Block::get(0));
									$level->setBlock($target->asVector3()->add(0,1,-2), Block::get(0));
									return true;
							}
					}

			}

			return true;
		}

		return false;
	}

	/**
	 * @param Item $item
	 *
	 * @return array
	 */
	public function getDrops(Item $item = null) : array{
		$tile = $this->level->getTile($this);
		if($tile instanceof SkullTile){
			return [
				Item::get(Item::MOB_HEAD, $tile->getType(), 1)
			];
		}
		return [];
	}
}
