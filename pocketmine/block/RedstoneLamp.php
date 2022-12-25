<?php

/**
 *
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * @author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\Player;

class RedstoneLamp extends RedstoneSource {
	protected int $id = self::REDSTONE_LAMP;

	public function __construct(int $meta = 0){
		$this->meta = $meta;
	}

	public function isSolid(): bool{
		return true;
	}

	public function getName() : string{
		return "Redstone Lamp";
	}

	public function getToolType(): int{
		return Tool::TYPE_PICKAXE;
	}

	public function redstoneTick(): void{
		if($this->getHighestSignalAround(true) > 0){
			if(!$this->existsOriginalSource()){
				$this->deactivateInTheread();
			}else{
				$this->activateInTheread();
			}
		}else{
			$this->deactivateInTheread();
		}
	}

	public function activateInTheread(): void{
		if(!$this->activated){
			$this->activated = true;
			$lamp = new LitRedstoneLamp();
			$lamp->x = $this->x;
			$lamp->y = $this->y;
			$lamp->z = $this->z;
			$this->task->pushThreadToMain($lamp);
		}
	}

	public function deactivateInTheread(): void{
		if($this->activated){
			$this->activated = false;
			$lamp = new RedstoneLamp();
			$lamp->x = $this->x;
			$lamp->y = $this->y;
			$lamp->z = $this->z;
			$this->task->pushThreadToMain($lamp);
		}
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null): bool{
		parent::place($item, $block, $target, $face, $fx, $fy, $fz, $player);
		$this->getLevel()->setBlock($this, $this, true, true);
		return true;
	}

	public function getHardness(): float{
		return 0.3;
	}
}
