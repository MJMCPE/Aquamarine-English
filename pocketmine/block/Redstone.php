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
use pocketmine\item\TieredTool;
use pocketmine\item\Tool;
use pocketmine\Player;

class Redstone extends RedstoneSource {

	protected int $id = self::REDSTONE_BLOCK;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function getSignalStrength(): int{
		return 15;
	}

	public function emitsSignal(): bool{
		return true;
	}

	public function isSolid(): bool{
		return true;
	}

	public function isActivated(Block $from = null): bool{
		return true;
	}

	public function getToolHarvestLevel() : int{
		return TieredTool::TIER_WOODEN;
	}

	public function getHardness(): float{
		return 5;
	}

	public function getToolType(): int{
		return Tool::TYPE_PICKAXE;
	}

	public function getName() : string{
		return "Block of Redstone";
	}

	public function redstoneTick(): void{
		if($this->isActivated()){
			$this->tryActivateTNT();
		}
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null): bool{
		parent::place($item, $block, $target, $face, $fx, $fy, $fz, $player);
		$this->getLevel()->setBlock($block, $this, true, true);
		return true;
	}

	public function getDrops(Item $item = null) : array{
		if($item->isPickaxe() >= Tool::TIER_WOODEN){
			return [
				Item::get(Item::REDSTONE_BLOCK, 0, 1),
			];
		}else{
			return [];
		}
	}
}
