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

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\item\Item;
use pocketmine\item\Tool;
use pocketmine\Player;
use pocketmine\tile\Tile;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\StringTag;

class Piston extends RedstoneSource{

	protected int $id = self::PISTON;

	public $meta = 0;
	public int $maxMoveBlocks = 13;
	public array $noMoveBlocks = [Block::AIR, Block::OBSIDIAN, Block::BEDROCK, Block::COMMAND_BLOCK];

	public function __construct($meta = 0){
		$this->meta = $meta;
	}

	public function isSticky(): bool{
	 return false;
	}

	public function getHardness(): float{
		return 1;
	}

	public function getToolType(): int{
		return Tool::TYPE_AXE;
	}

	public function getName(): string{
		return "Piston";
	}

	public function getFace() {
		return $this->meta & 0x07; // first 3 bits is face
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

	public function onRestoneActivate(): void{
		if($this->moveNextBlocks()){
			$this->activated = true;
			$this->getLevel()->getTile($this)->close();
			$tile = Tile::createTile(Tile::PISTON_ARM, $this->getLevel(), new CompoundTag("", [
				new StringTag("id", Tile::PISTON_ARM),
				new IntTag("x", $this->x),
				new IntTag("y", $this->y),
				new IntTag("z", $this->z),
				new FloatTag("Progress", 1.0),
				new ByteTag("State", 0),
				new ByteTag("Sticky", $this->isSticky() ? 1 : 0),
			]));
			$tile->spawnToAll();
		}
	}

	public function onRestoneDeactivate(): void{
		if($this->isSticky()){
			$this->moveBlockBackwards();
		}
		$this->activated = false;
		$this->getLevel()->getTile($this)->close();
		$tile = Tile::createTile(Tile::PISTON_ARM, $this->getLevel(), new CompoundTag("", [
			new StringTag("id", Tile::PISTON_ARM),
			new IntTag("x", $this->x),
			new IntTag("y", $this->y),
			new IntTag("z", $this->z),
			new FloatTag("Progress", 0.0),
			new ByteTag("State", 0),
			new ByteTag("Sticky", $this->isSticky() ? 1 : 0),
		]));
		$tile->spawnToAll();
	}

	public function moveNextBlocks(): bool{
		$oldBlock = $this->getSide($this->getExtendSide());
		for($i = 1; $i <= $this->maxMoveBlocks; $i++){
			$nextBlock = $this->getSide($this->getExtendSide(), $i);
			if(in_array($nextBlock->getId(), $this->noMoveBlocks) or !$nextBlock->isSolid()){
				if(!$nextBlock->isSolid() and !$nextBlock->isTransparent()){
					$drops = $nextBlock->getDrops(); //Fixes tile entities being deleted before getting drops
					foreach($drops as $item){
						if($item->getCount() > 0) {
							$this->getLevel()->dropItem($nextBlock->add(0.5, 0.5, 0.5), $item);
						}
					}
					$nextBlock->onBreak();
					return true;
				}elseif($nextBlock->getId() !== 0){
					return false;
				}
				$this->getLevel()->setBlock($nextBlock, $oldBlock);
				break;
			}
			$this->getLevel()->setBlock($nextBlock, $oldBlock);
			$oldBlock = $nextBlock;
		}
		if($i > 1 and $i < $this->maxMoveBlocks + 1){
			$this->getLevel()->setBlock($this->getSide($this->getExtendSide()), Block::get(Block::AIR));
		}
		if($i === $this->maxMoveBlocks + 1){
			return false;
		}
		return true;
	}

	public function moveBlockBackwards(): void{
		$nextBlock = $this->getSide($this->getExtendSide(), 2);
		if(!in_array($nextBlock->getId(), $this->noMoveBlocks) and $nextBlock->isSolid()){
			$this->getLevel()->setBlock($this->getSide($this->getExtendSide()), $nextBlock);
			$this->getLevel()->setBlock($nextBlock, Block::get(Block::AIR));
		}
		/*
		Move all the blocks instead of just one, not sure why but let's leave it here
		$oldBlock = $this->getSide($this->getExtendSide());
		for($i = 2; $i <= $this->maxMoveBlocks; $i++){
			$nextBlock = $this->getSide($this->getExtendSide(), $i);
			$this->getLevel()->setBlock($oldBlock, $nextBlock);
			if($nextBlock->getId() === 0){
				break;
			}
			$oldBlock = $nextBlock;
		}*/
	}

	public function getExtendSide() {
		return match($this->getFace()){
			0 => self::SIDE_DOWN,
			1 => self::SIDE_UP,
			2 => self::SIDE_SOUTH,
			3 => self::SIDE_NORTH,
			4 => self::SIDE_EAST,
			5 => self::SIDE_WEST,
			default => null,
		};
	}

	public function createPistonArm(): void{
		Tile::createTile(Tile::PISTON_ARM, $this->getLevel(), new CompoundTag("", [
			new StringTag("id", Tile::PISTON_ARM),
			new IntTag("x", (int) $this->x),
			new IntTag("y", (int) $this->y),
			new IntTag("z", (int) $this->z),
			new FloatTag("Progress", 0.0),
			new ByteTag("State", 0),
			new ByteTag("Sticky", $this->isSticky() ? 1 : 0),
		]));
	}

	public function place(Item $item, Block $block, Block $target, $face, $fx, $fy, $fz, Player $player = null): bool{
		if($player instanceof Player){
			$pitch = $player->getPitch();
			if(abs($pitch) >= 45){
				if($pitch < 0) $f = 4;
				else $f = 5;
			}else $f = $player->getDirection();
		}else $f = 0;
		$this->meta = match($f){
			0 => 5,
			1 => 3,
			2 => 4,
			3 => 2,
			4 => 0,
			5 => 1,
		};
		$this->createPistonArm();
		parent::place($item, $block, $target, $face, $fx, $fy, $fz, $player);
		$this->getLevel()->setBlock($this, $this, true, true);
		return true;
	}

	public function getDrops(Item $item = null) : array{
		return [
			Item::get($this->getId(), 0, 1)
		];
	}
}
