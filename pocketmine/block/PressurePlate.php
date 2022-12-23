<?php

/*
 *
 *  _____   _____   __   _   _   _____  __    __  _____
 * /  ___| | ____| |  \ | | | | /  ___/ \ \  / / /  ___/
 * | |     | |__   |   \| | | | | |___   \ \/ /  | |___
 * | |  _  |  __|  | |\   | | | \___  \   \  /   \___  \
 * | |_| | | |___  | | \  | | |  ___| |   / /     ___| |
 * \_____/ |_____| |_|  \_| |_| /_____/  /_/     /_____/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author iTX Technologies
 * @link https://itxtech.org
 *
 */

namespace pocketmine\block;

use pocketmine\entity\Entity;
use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\level\sound\GenericSound;
use pocketmine\math\Vector3;
use pocketmine\Player;

class PressurePlate extends RedstoneSource {
	protected $activateTime = 0;
	protected $canActivate = true;

	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function hasEntityCollision(){
		return true;
	}

	public function emitsSignal(): bool{
		return $this->isActivated();
	}

	public function getSignalStrength(): int{
		return 15;
	}

	public function redstoneTick(): void{
		if($this->isActivated()){
			$this->tryActivateTNT();
		}
	}

	public function onEntityCollide(Entity $entity){
		if($this->getLevel()->getServer()->redstoneEnabled and $this->canActivate){
			if(!$this->isActivated()){
				$this->meta = 1;
				$this->getLevel()->setBlock($this, $this, true, false);
				$this->getLevel()->addSound(new GenericSound($this, 1000));
				$this->getLevel()->scheduleUpdate($this, 2);
				$this->getLevel()->redstoneTask->pushMainToThread($this);
			}
		}
	}

	/**
	 * @param Block|null $from
	 *
	 * @return bool
	 */
	public function isActivated(Block $from = null){
		return ($this->meta == 0) ? false : true;
	}

	/**
	 * @param int $type
	 *
	 * @return bool|int
	 */
	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_NORMAL){
			$below = $this->getSide(Vector3::SIDE_DOWN);
			if($below instanceof Transparent){
				$this->getLevel()->useBreakOn($this);
				return Level::BLOCK_UPDATE_NORMAL;
			}
		}
		if($type === Level::BLOCK_UPDATE_SCHEDULED){
			if($this->isActivated()){
				if(!$this->isCollided()){
					$this->meta = 0;
					$this->getLevel()->setBlock($this, $this, true, false);
					$this->getLevel()->redstoneTask->pushMainToThread($this);
					return Level::BLOCK_UPDATE_SCHEDULED;
				}else{
					$this->getLevel()->scheduleUpdate($this, 2);
				}
			}
		}
		return true;
	}

	public function isCollided(){
		foreach($this->getLevel()->getEntities() as $p){
			$blocks = $p->getBlocksAround();
			if(isset($blocks[Level::blockHash($this->x, $this->y, $this->z)])) return true;
		}
		return false;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null): bool{
		$below = $this->getSide(Vector3::SIDE_DOWN);
		if(!$below instanceof Transparent and $below->isSolid()){
			$this->getLevel()->setBlock($block, $this, true, false);
			parent::place($item, $block, $target, $face, $fx, $fy, $fz, $player);
			return true;
		}
		return false;
	}

	public function onBreak(Item $item = null){
		if($this->isActivated()){
			$this->meta = 0;
			$this->getLevel()->redstoneTask->pushMainToThread($this);
		}
		$this->canActivate = false;
		parent::onBreak();
	}

	public function getHardness(): float{
		return 0.5;
	}

	public function getResistance():float{
		return 2.5;
	}
}
