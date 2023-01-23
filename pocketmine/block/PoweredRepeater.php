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

use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\Player;

class PoweredRepeater extends RedstoneSource {
	protected int $id = self::POWERED_REPEATER_BLOCK;
	protected int $ticks = 0;
	protected int $shouldActivate = 0;
	protected int $shouldDeactivate = 0;

	const ACTION_ACTIVATE = "Repeater Activate";
	const ACTION_DEACTIVATE = "Repeater Deactivate";

	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function getName() : string{
		return "Powered Repeater";
	}

	public function getSignalStrength(): int{
		return 15;
	}

	public function emitsSignal(): bool{
		return $this->isActivated();
	}

	public function isActivated(Block $from = null){
		return $this->activated;
	}

	public function getDirection() : int{
		$direction = 0;
		switch($this->meta % 4){
			case 0:
				$direction = 3;
				break;
			case 1:
				$direction = 4;
				break;
			case 2:
				$direction = 2;
				break;
			case 3:
				$direction = 5;
				break;
		}
		return $direction;
	}

	/**
	 * @return int
	 */
	public function getOppositeDirection() : int{
		return static::getOppositeSide($this->getDirection());
	}

	public function getDelayLevel() : int{
		return round(($this->meta - ($this->meta % 4)) / 4) + 1;
	}

	public function redstoneTick(): void{
		$this->ticks++;
		if(($signal = $this->getHighestSignalAround(true)) > 0){
			if(!$this->existsOriginalSource()){
				if($this->shouldDeactivate === 0){
					$this->shouldDeactivate = $this->ticks + ($this->getDelayLevel() * 5);
				}
				if($this->ticks > $this->shouldDeactivate){
					$this->shouldDeactivate = 0;
					$this->deactivateInTheread();
				}
			}else{
				if($this->shouldActivate === 0){
					$this->shouldActivate = $this->ticks + ($this->getDelayLevel() * 5);
				}
				if($this->ticks > $this->shouldActivate){
					$this->shouldActivate = 0;
					$this->activateInTheread();
				}
			}
		}else{
			if($this->shouldDeactivate === 0){
				$this->shouldDeactivate = $this->ticks + ($this->getDelayLevel() * 5);
			}
			if($this->ticks > $this->shouldDeactivate){
				$this->shouldDeactivate = 0;
				$this->deactivateInTheread();
			}
		}
		if($this->isActivated()){
			$this->shouldActivate = 0;
			$this->tryActivateTNT();
		}else{
			$this->shouldDeactivate = 0;
		}
	}

	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_NORMAL){
			$down = $this->getSide(Vector3::SIDE_DOWN);
			if(!$down->isSolid()){
				$this->getLevel()->useBreakOn($this);
				return Level::BLOCK_UPDATE_NORMAL;
			}
		}
		return true;
	}

	public function deactivateInTheread(): void{
		if($this->id !== self::UNPOWERED_REPEATER_BLOCK){
			$this->id = self::UNPOWERED_REPEATER_BLOCK;
		}
		parent::deactivateInTheread();
	}

	public function activateInTheread(): void{
		if($this->id !== self::POWERED_REPEATER_BLOCK){
			$this->id = self::POWERED_REPEATER_BLOCK;
		}
		parent::activateInTheread();
	}

	public function onActivate(Item $item, Player $player = null): bool{
		$meta = $this->meta + 4;
		if($meta > 15) $this->meta = $this->meta % 4;
		else $this->meta = $meta;
		$this->getLevel()->setBlock($this, $this, true, false);
		$this->getLevel()->redstoneTask->pushMainToThread($this);
		return true;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null): bool{
		if($player instanceof Player){
			$this->meta = ((int) $player->getDirection() + 5) % 4;
		}
		$this->getLevel()->setBlock($this, $this, true, false);
		parent::place($item, $block, $target, $face, $fx, $fy, $fz, $player);
		return true;
	}

	public function getDrops(Item $item = null) : array{
		return [
			Item::get(Item::REPEATER, 0, 1)
		];
	}
}
