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
use pocketmine\level\sound\ButtonClickSound;
use pocketmine\math\Vector3;
use pocketmine\Player;

class Lever extends RedstoneSource {
	protected int $id = self::LEVER;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function redstoneTick(): void{
		$this->tryActivateTNT();
	}

	public function emitsSignal(): bool{
		return $this->isActivated();
	}

	public function getSignalStrength(): int{
		return 15;
	}

	public function getName() : string{
		return "Lever";
	}

	public function onUpdate($type){
		if($type === Level::BLOCK_UPDATE_NORMAL){
			$side = $this->getDamage();
			if($this->isActivated()) $side ^= 0x08;
			$faces = [
				5 => 0,
				6 => 0,
				3 => 2,
				1 => 4,
				4 => 3,
				2 => 5,
				0 => 1,
				7 => 1,
			];

			$block = $this->getSide($faces[$side]);
			if($block->isTransparent()){
				$this->getLevel()->useBreakOn($this);

				return Level::BLOCK_UPDATE_NORMAL;
			}
		}
		return false;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null): bool{
		if(!$target->isTransparent() and $target->isSolid()){
			parent::place($item, $block, $target, $face, $fx, $fy, $fz, $player);
			$faces = [
				3 => 3,
				2 => 4,
				4 => 2,
				5 => 1,
			];
			if($face === 0){
				$to = $player instanceof Player ? $player->getDirection() : 0;
				$this->meta = ($to % 2 != 1 ? 0 : 7);
			}elseif($face === 1){
				$to = $player instanceof Player ? $player->getDirection() : 0;
				$this->meta = ($to % 2 != 1 ? 6 : 5);
			}else{
				$this->meta = $faces[$face];
			}
			$this->getLevel()->setBlock($block, $this, true, false);
			return true;
		}
		return false;
	}

	public function onActivate(Item $item, Player $player = null): bool{
		$this->meta ^= 0x08;
		$this->getLevel()->setBlock($this, $this, true, false);
		$this->getLevel()->addSound(new ButtonClickSound($this));
		if($this->canCalc()){
			$this->getLevel()->redstoneTask->pushMainToThread($this);
		}
		return true;
	}

	public function onBreak(Item $item = null){
		if($this->isActivated()){
			$this->meta ^= 0x08;
		}
		parent::onBreak();
	}

	public function isActivated(Block $from = null): bool{
		return (($this->meta & 0x08) === 0x08);
	}

	public function getHardness(): float{
		return 0.5;
	}

	public function getResistance(): float{
		return 2.5;
	}

	public function getDrops(Item $item = null) : array{
		return [
			Item::get(Item::LEVER, 0, 1),
		];
	}
}
