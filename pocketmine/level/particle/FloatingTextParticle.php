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
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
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

	private string $text;
	private string $title;
	private array $currentViewers = [];

	public function __construct(Position $position, string $text = "", string $title = ""){
		if(!$position->getLevel() instanceof Level){
			throw new \InvalidArgumentException("No level given");
		}
		$this->text = $text;
		$this->title = $title;
		$this->id = Entity::$entityCount++;
		$this->setLevel($position->getLevel());
		$this->x = $position->x;
		$this->y = $position->y;
		$this->z = $position->z;
		$this->scheduleUpdate();
	}

	public function __destruct(){
		
	}

	public function initEntity(){}

	public function getText(): string{
		return $this->text;
	}

	public function getTitle(): string{
		return $this->title;
	}

	public function setText(string $text){
		$this->text = $text;
		$this->update();
	}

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

		foreach($this->currentViewers as $player){
			$player->dataPacket($pk);
		}
	}

	public function onUpdate(int $currentTick): bool{
		if($this->closed){
			return false;
		}

		if($currentTick % 10 === 0){
			$viewersForPosition = $this->level->getViewersForPosition($this);
			foreach($this->currentViewers as $player){
				if(!isset($viewersForPosition[$player->getLoaderId()])){
					$this->despawnFrom($player, false);
				}
			}

			foreach($viewersForPosition as $player){
				if(isset($this->hasSpawned[$player->getLoaderId()])){
					if(!isset($this->currentViewers[$player->getLoaderId()])){
						$this->spawnTo($player);
					}
				}
			}
		}

		return true;
	}

	public function spawnTo(Player $player){
		$this->hasSpawned[$player->getLoaderId()] = $player;
		$this->currentViewers[$player->getLoaderId()] = $player;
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
		$pk = new RemoveEntityPacket();
		$pk->eid = $this->getId();
		$player->dataPacket($pk);
		unset($this->currentViewers[$player->getLoaderId()]);
		if($fully){
			unset($this->hasSpawned[$player->getLoaderId()]);
		}
	}

	public function spawnToAll(){
		foreach($this->getLevel()->getPlayers() as $player){
			$this->spawnTo($player);
		}
	}

	public function despawnFromAll(){
		foreach($this->getLevel()->getPlayers() as $player){
			$this->despawnFrom($player);
		}
	}

	public function saveNBT(){}
}
