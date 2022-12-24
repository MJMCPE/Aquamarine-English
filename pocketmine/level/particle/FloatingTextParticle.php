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

namespace pocketmine\level\particle;

use pocketmine\entity\Entity;
use pocketmine\item\Item;
use pocketmine\level\Position;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\protocol\SetEntityDataPacket;
use pocketmine\network\mcpe\protocol\AddPlayerPacket;
use pocketmine\network\mcpe\protocol\RemoveEntityPacket;
use pocketmine\utils\UUID;
use pocketmine\Player;

class FloatingTextParticle extends Entity{

	private $text;
	private $title;

	public function __construct(Position $position, string $text = "", string $title = ""){
		if(!$position->level instanceof Level){
			throw new \InvalidArgumentException("Invalid level given");
		}
		$nbt = new CompoundTag("", [
			"Pos" => new ListTag("Pos", [
				new DoubleTag("", $position->x),
        new DoubleTag("", $position->y),
        new DoubleTag("", $position->z)
			]),
			"Motion" => new ListTag("Motion", [
				new DoubleTag("", 0),
        new DoubleTag("", 0),
        new DoubleTag("", 0)
			]),
			"Rotation" => new ListTag("Rotation", [
				new FloatTag("", 0),
        new FloatTag("", 0),
			]),
		]);

		parent::__construct($position->level, $nbt);
		$this->text = $text;
		$this->title = $title;
	}

	/**
	 * @return string
	 */
	public function getText(): string{
		return $this->text;
	}

	/**
	 * @return string
	 */
	public function getTitle(): string{
		return $this->title;
	}

	/**
	 * @param $text
	 */
	public function setText(string $text){
		$this->text = $text;
		$this->update();
	}

	/**
	 * @param $title
	 */
	public function setTitle(string $title){
		$this->title = $title;
		$this->update();
	}

	public function update(): void{
		$pk = new SetEntityDataPacket();
		$pk->eid = $this->getId();
		$flags = (
			(1 << Entity::DATA_FLAG_CAN_SHOW_NAMETAG) |
			(1 << Entity::DATA_FLAG_ALWAYS_SHOW_NAMETAG) |
			(1 << Entity::DATA_FLAG_IMMOBILE)
		);
		$pk->metadata = [
			Entity::DATA_FLAGS => [Entity::DATA_TYPE_LONG, $flags],
			Entity::DATA_NAMETAG => [Entity::DATA_TYPE_STRING, $this->title . ($this->text !== "" ? "\n" . $this->text : "")],
			Entity::DATA_SCALE => [Entity::DATA_TYPE_FLOAT, 0]
		];

		foreach($this->getViewers() as $player){
			$player->dataPacket($pk);
		}
	}

	public function onUpdate(int $currentTick): bool{
		if($this->closed){
			return false;
		}

		$viewersForPosition = $this->level->getViewersForPosition($this);
		foreach($this->hasSpawned as $player){
			if(!isset($viewersForPosition[$player->getLoaderId()])){
				$this->despawnFrom($player, false);
			}else{
				unset($viewersForPosition[$player->getLoaderId()]);
			}
		}
		foreach($viewersForPosition as $player){
			if(isset($this->hasSpawned[$player->getLoaderId()])){
				$this->spawnTo($player);
			}
		}

		return true;
	}

	public function spawnTo(Player $player){
		parent::spawnTo($player);
		$pk = new AddPlayerPacket();
		$pk->uuid = UUID::fromRandom();
		$pk->username = $this->title;
		$pk->eid = $this->getId();
		$pk->x = $this->x;
		$pk->y = $this->y - 0.50;
		$pk->z = $this->z;
		$pk->item = Item::get(Item::AIR, 0, 0);
		$flags = (
			(1 << Entity::DATA_FLAG_CAN_SHOW_NAMETAG) |
			(1 << Entity::DATA_FLAG_ALWAYS_SHOW_NAMETAG) |
			(1 << Entity::DATA_FLAG_IMMOBILE)
		);
		$pk->metadata = [
			Entity::DATA_FLAGS => [Entity::DATA_TYPE_LONG, $flags],
			Entity::DATA_NAMETAG => [Entity::DATA_TYPE_STRING, $this->title . ($this->text !== "" ? "\n" . $this->text : "")],
			Entity::DATA_SCALE => [Entity::DATA_TYPE_FLOAT, 0]
		];
		$player->dataPacket($pk);
	}

	public function despawnFrom(Player $player, bool $fully = true){
		if($fully){
			parent::despawnFrom($player, $fully);
		}else{
			$pk = new RemoveEntityPacket();
			$pk->eid = $this->getId();
			$player->dataPacket($pk);
		}
	}

	public function saveNBT(){}
}
