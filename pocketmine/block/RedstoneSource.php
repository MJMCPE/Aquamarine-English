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
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\nbt\tag\StringTag;

/*
 * This class is the power of all redstone blocks!
 */

class RedstoneSource extends Solid {
	protected $activated = false;
	/**
	 * RedstoneSource constructor.
	 */
	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function emitsSignal(): bool{
		return false;
	}

	public function isActivated(?Block $from = null){
		return $this->activated;
	}

	public function canCalc(): bool{
		return $this->getLevel()->getServer()->redstoneEnabled;
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null){
		$this->getLevel()->setBlock($this, $this, true);
		if($this->canCalc()){
			$this->getLevel()->redstoneTask->pushMainToThread($this);
		}
	}

	public function activateInTheread(): void{
		if(!$this->activated){
			$this->activated = true;
			$this->task->pushThreadToMain($this);
		}
	}

	public function deactivateInTheread(): void{
		if($this->activated){
			$this->activated = false;
			$this->task->pushThreadToMain($this);
		}
	}

	public function getHighestSignalAround(): int{
		$sides = [
			Vector3::SIDE_EAST,
			Vector3::SIDE_WEST,
			Vector3::SIDE_SOUTH,
			Vector3::SIDE_NORTH
		];
		$signal = 0;
		foreach($sides as $side){
			$block = $this->task->getBlockAt($this->getSide($side, 1));
			if($block instanceof RedstoneSource){
				if($block->emitsSignal()){
					if($block->getSignalStrength() > $signal){
						$signal = $block->getSignalStrength();
					}
				}
			}
		}

		$baseBlock = $this->add(0, 1, 0);
		foreach($sides as $side){
			$block = $this->task->getBlockAt($baseBlock->getSide($side, 1));
			if($block instanceof RedstoneSource){
				if($block->emitsSignal()){
					if($block->getSignalStrength() > $signal){
						$signal = $block->getSignalStrength();
					}
				}
			}
		}

		$baseBlock = $this->add(0, -1, 0);
		foreach($sides as $side){
			$block = $this->task->getBlockAt($baseBlock->getSide($side, 1));
			if($block instanceof RedstoneSource){
				if($block->emitsSignal()){
					if($block->getSignalStrength() > $signal){
						$signal = $block->getSignalStrength();
					}
				}
			}
		}
		return $signal;
	}

	public function redstoneTick(): void{
		if($this->getHighestSignalAround() > 0){
			$this->activateInTheread();
		}else{
			$this->deactivateInTheread();
		}
	}

	public function saveNBT(): void{
		$this->namedtag = new CompoundTag("", [
			"Id" => new IntTag("Id", $this->getId()),
			"Damage" => new IntTag("Damage", $this->getDamage()),
			"x" => new IntTag("x", $this->x),
			"y" => new IntTag("y", $this->y),
			"z" => new IntTag("z", $this->z)
		]);
	}

	/**
	 * @param Item $item
	 *
	 * @return mixed|void
	 */
	public function onBreak(Item $item){
		$this->getLevel()->setBlock($this, new Air(), true);
		if($this->canCalc()){
			$this->getLevel()->redstoneTask->pushMainToThread($this, true);
		}
	}

	/**
	 * @param Block $block
	 */
	public function activateBlockWithoutWire(Block $block){

		if(($block instanceof Door) or ($block instanceof Trapdoor) or ($block instanceof FenceGate)){
			if(!$block->isOpened()) $block->onActivate(new Item(0));
		}
		if($block->getId() === Block::TNT) $block->onActivate(new Item(Item::FLINT_AND_STEEL));
		/** @var InactiveRedstoneLamp $block */
		if($block->getId() === Block::REDSTONE_LAMP) $block->turnOn();
		/** @var Dropper|Dispenser $block */
		if($block->getId() === Block::DROPPER or $block->getId() == Block::DISPENSER) $block->activate();

		/** @var PoweredRepeater $block */
		if($block->getId() === Block::UNPOWERED_REPEATER_BLOCK){
			if($this->equals($block->getSide($block->getDirection()))) $block->activate();
		}
	}

	/**
	 * @return int
	 */
	public function getStrength(){
		if($this->isActivated()) return $this->maxStrength;
		return 0;
	}
}
