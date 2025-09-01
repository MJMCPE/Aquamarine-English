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
use pocketmine\level\Position;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\{AddEntityPacket, RemoveEntityPacket, SetEntityDataPacket};
use pocketmine\network\mcpe\protocol\MoveEntityPacket;
use pocketmine\Player;

class FloatingTextParticle extends Entity{

	private array $lines = [];
	/** @var Player[] */
	private array $currentViewers = [];

	private static $flags = (
		(1 << Entity::DATA_FLAG_CAN_SHOW_NAMETAG) |
		(1 << Entity::DATA_FLAG_ALWAYS_SHOW_NAMETAG) |
		(1 << Entity::DATA_FLAG_IMMOBILE)
	);

	public function __construct(Position $position, private string $text = "", private string $title = "", private bool $autoSpawnToEveryone = false){
		if(!$position->getLevel() instanceof Level){
			throw new \InvalidArgumentException("No level given");
		}
		$this->title = $title;
		$this->id = Entity::$entityCount++;
		$this->setText($text);
		$this->setLevel($position->getLevel());
		$this->x = $position->x;
		$this->y = $position->y;
		$this->z = $position->z;
		$this->scheduleUpdate();
	}

	public function __destruct(){}

	public function initEntity(): void{}

	public function getText(): string{
		return $this->text;
	}

	public function getTitle(): string{
		return $this->title;
	}

	public function setText(string $text): void{
		$this->text = $text;
		$lines = explode("\n", $text);
		if(count($lines) < count($this->lines)){
			for($i = count($this->lines); $i > count($lines); $i--){
				$this->removeLine($i);
			}
		}
		foreach($lines as $index => $line){
			$this->setLine($index, $line);
		}
		$this->updateText();
	}

	public function setLine(int $index, string $text): void{
		$this->lines[$index]["text"] = $text;
		if(!isset($this->lines[$index]["id"])){
			$this->lines[$index]["id"] = Entity::$entityCount++;
		}
	}

	public function removeLine(int $index): void{
		$pk = new RemoveEntityPacket();
		$pk->eid = $this->lines[$index]["id"];
		foreach($this->currentViewers as $player){
			$player->dataPacket($pk);
		}
	}

	public function setTitle(string $title): void{
		$this->title = $title;
		$this->updateTitle();
	}

	public function setAutoSpawnToEveryone(bool $autoSpawn): void{
		$this->autoSpawnToEveryone = $autoSpawn;
	}

	public function isAutoSpawnToEveryone(): bool{
		return $this->autoSpawnToEveryone;
	}

	public function update(): void{
		$this->updateTitle();
		$this->updateText();
	}

	public function updateTitle(): void{
		$pk = new SetEntityDataPacket();
		$pk->eid = $this->getId();
		$pk->metadata = [
			Entity::DATA_FLAGS => [Entity::DATA_TYPE_LONG, self::$flags],
			Entity::DATA_NAMETAG => [Entity::DATA_TYPE_STRING, $this->title],
			Entity::DATA_SCALE => [Entity::DATA_TYPE_FLOAT, 0]
		];

		foreach($this->currentViewers as $player){
			$player->dataPacket($pk);
		}
	}

	public function updateText(): void{
		foreach($this->lines as $index => $data){
			$pk = new SetEntityDataPacket();
			$pk->eid = $data["id"];
			$flags = (
				(1 << Entity::DATA_FLAG_CAN_SHOW_NAMETAG) |
				(1 << Entity::DATA_FLAG_ALWAYS_SHOW_NAMETAG) |
				(1 << Entity::DATA_FLAG_IMMOBILE)
			);
			$pk->metadata = [
				Entity::DATA_FLAGS => [Entity::DATA_TYPE_LONG, self::$flags],
				Entity::DATA_NAMETAG => [Entity::DATA_TYPE_STRING, $data["text"]],
				Entity::DATA_SCALE => [Entity::DATA_TYPE_FLOAT, 0]
			];

			foreach($this->currentViewers as $player){
				$player->dataPacket($pk);
			}
		}
	}

	public function spawnTo(Player $player): void{
		$this->hasSpawned[$player->getLoaderId()] = $player;
		$this->currentViewers[$player->getLoaderId()] = $player;

		$pk = new AddEntityPacket();
		$pk->type = 19;
		$pk->eid = $this->getId();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = 0;
		$pk->speedY = 0;
		$pk->speedZ = 0;
		$pk->metadata = [
			Entity::DATA_FLAGS => [Entity::DATA_TYPE_LONG, self::$flags],
			Entity::DATA_NAMETAG => [Entity::DATA_TYPE_STRING, $this->title],
			Entity::DATA_SCALE => [Entity::DATA_TYPE_FLOAT, 0]
		];
		$player->dataPacket($pk);

		$pk = new MoveEntityPacket();
		$pk->eid = $this->getId();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->yaw = $pk->headYaw = $pk->pitch = 0;
		$player->dataPacket($pk);

		foreach($this->lines as $index => $data){
			$pk = new AddEntityPacket();
			$pk->type = 19;
			$pk->eid = $data["id"];
			$pk->x = $this->x;
			$pk->y = $this->y - $index / 3.6 - 0.5;
			$pk->z = $this->z;
			$pk->speedX = 0;
			$pk->speedY = 0;
			$pk->speedZ = 0;
			$pk->metadata = [
				Entity::DATA_FLAGS => [Entity::DATA_TYPE_LONG, self::$flags],
				Entity::DATA_NAMETAG => [Entity::DATA_TYPE_STRING, $data["text"]],
				Entity::DATA_SCALE => [Entity::DATA_TYPE_FLOAT, 0]
			];
			$player->dataPacket($pk);

			$pk = new MoveEntityPacket();
			$pk->eid = $data["id"];
			$pk->x = $this->x;
			$pk->y = $this->y - $index / 3.6 - 0.5;
			$pk->z = $this->z;
			$pk->yaw = $pk->headYaw = $pk->pitch = 0;
			$player->dataPacket($pk);
		}
	}

	public function despawnFrom(Player $player, bool $fully = true): void{
		foreach($this->lines as $index => $text){
			$pk = new RemoveEntityPacket();
			$pk->eid = $this->lines[$index]["id"];
			$player->dataPacket($pk);
		}
		$pk = new RemoveEntityPacket();
		$pk->eid = $this->getId();
		$player->dataPacket($pk);
		unset($this->currentViewers[$player->getLoaderId()]);
		if($fully){
			unset($this->hasSpawned[$player->getLoaderId()]);
		}
	}

	public function spawnToAll(): void{
		foreach($this->getLevel()->getViewersForPosition($this) as $player){
			$this->spawnTo($player);
		}
	}

	public function despawnFromAll(): void{
		foreach($this->getViewers() as $player){
			$this->despawnFrom($player);
		}
	}

	public function onUpdate(int $currentTick): bool{
		if($this->closed){
			return false;
		}

		if($currentTick % 20 === 0){
			$viewersForPosition = $this->level->getViewersForPosition($this);
			foreach($this->currentViewers as $player){
				if(!isset($viewersForPosition[$player->getLoaderId()])){
					$this->despawnFrom($player, false);
				}
			}

			foreach($viewersForPosition as $player){
				if($this->autoSpawnToEveryone or isset($this->hasSpawned[$player->getLoaderId()])){
					if(!isset($this->currentViewers[$player->getLoaderId()])){
						$this->spawnTo($player);
					}
				}
			}
		}

		return true;
	}

	public function close(): void{
		if(!$this->closed){
			$this->closed = true;

			$this->despawnFromAll();
			$this->hasSpawned = [];

			if($this->chunk !== null){
				$this->chunk->removeEntity($this);
				$this->chunk = null;
			}

			if($this->isValid()){
				$this->getLevel()->removeEntity($this);
			}

			$this->namedtag = null;
		}
	}

	public function saveNBT(): void{}

	public function setPosition(Vector3 $pos): bool{
		if($this->closed){
			return false;
		}

		if($pos instanceof Position and $pos->level !== null and $pos->level !== $this->getLevel()){
			if($this->switchLevel($pos->getLevel()) === false){
				return false;
			}
		}

		$this->x = $pos->x;
		$this->y = $pos->y;
		$this->z = $pos->z;
		return true;
	}

	public function setPositionTo(float $x, float $y, float $z): bool{
		if($this->closed){
			return false;
		}

		$this->x = $x;
		$this->y = $y;
		$this->z = $z;
		return true;
	}
}
