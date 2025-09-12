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
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

namespace pocketmine\entity;

use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\ItemDespawnEvent;
use pocketmine\event\entity\ItemSpawnEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\network\mcpe\protocol\AddItemEntityPacket;
use pocketmine\Player;

class Item extends Entity {
	public const int NETWORK_ID = EntityIds::ITEM;

	protected ?string $owner = null;
	protected ?string $thrower = null;
	protected int $pickupDelay = 0;
	protected ItemItem $item;

	public float $width = 0.25;
	public float $length = 0.25;
	public float $height = 0.25;

	protected int $maxDeadTicks = 0;
	protected float $baseOffset = 0.125;
	protected float $gravity = 0.04;
	protected float $drag = 0.02;

	public bool $canCollide = false;

	protected function initEntity(): void{
		parent::initEntity();

		$this->setMaxHealth(5);
		$this->setHealth((int) $this->namedtag["Health"]);

		if(isset($this->namedtag->PickupDelay)){
			$this->pickupDelay = (int) $this->namedtag["PickupDelay"];
		}
		if(isset($this->namedtag->Owner)){
			$this->owner = $this->namedtag["Owner"];
		}
		if(isset($this->namedtag->Thrower)){
			$this->thrower = $this->namedtag["Thrower"];
		}

		if(!isset($this->namedtag->Item)){
			$this->close();
			return;
		}

		$this->item = ItemItem::nbtDeserialize($this->namedtag->Item);
		if($this->item->isNull()){
			$this->close();
			return;
		}

		$this->server->getPluginManager()->callEvent(new ItemSpawnEvent($this));
	}

	public function getName(): string{
		return "Item";
	}

	public function fall(float $fallDistance): void{}

	public function attack(EntityDamageEvent $source): bool{
		if(
			$source->getCause() === EntityDamageEvent::CAUSE_VOID or
			$source->getCause() === EntityDamageEvent::CAUSE_FIRE_TICK or
			$source->getCause() === EntityDamageEvent::CAUSE_LAVA or
			$source->getCause() === EntityDamageEvent::CAUSE_ENTITY_EXPLOSION or
			$source->getCause() === EntityDamageEvent::CAUSE_BLOCK_EXPLOSION
		){
			return parent::attack($source);
		}
		return false;
	}

	public function onUpdate(int $currentTick): bool{
		$hasUpdate = parent::onUpdate($currentTick);
		if($currentTick % 20 === 0 or !$hasUpdate){
			if($this->tryStacking()){
				$this->respawnToAll();
			}
		}
		return $hasUpdate;
	}

	public function shouldAlwaysUpdate(): bool{
		return false;
	}

	protected function tryStacking(): bool{
		$changed = false;
		foreach($this->getLevel()->getNearbyEntities($this->boundingBox->expandedCopy(3, 3, 3)) as $entity){
			if($entity instanceof Item and $entity->getId() !== $this->getId() and $entity->getItem()->equals($this->item) and $this->item->getMaxStackSize() >= $entity->getItem()->getCount() + $this->item->getCount()){
				$this->item->setCount($this->item->getCount() + $entity->getItem()->getCount());
				$changed = true;
				$entity->close();
			}
		}
		return $changed;
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
 		$hasUpdate = parent::entityBaseTick($tickDiff);

 		if($this->isAlive()){
 			if($this->pickupDelay > 0 and $this->pickupDelay < 32767){ //Infinite delay
 				$this->pickupDelay -= $tickDiff;
 				if($this->pickupDelay < 0){
 					$this->pickupDelay = 0;
 				}
 			}

 			if($this->age > 6000){
 				$this->server->getPluginManager()->callEvent($ev = new ItemDespawnEvent($this));
 				if($ev->isCancelled()){
 					$this->age = 0;
 				}else{
					$this->close();
					return false;
 				}
 			}
 		}

 		return $hasUpdate;
 	}

 	protected function tryChangeMovement(): void{
 		$this->checkObstruction($this->x, $this->y, $this->z);
 		parent::tryChangeMovement();
 	}

	protected function applyDragBeforeGravity() : bool{
		return true;
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->Item = $this->item->nbtSerialize(-1, "Item");
		$this->namedtag->Health = new ShortTag("Health", (int) $this->getHealth());
		$this->namedtag->PickupDelay = new ShortTag("PickupDelay", $this->pickupDelay);
		if($this->owner !== null){
			$this->namedtag->Owner = new StringTag("Owner", $this->owner);
		}
		if($this->thrower !== null){
			$this->namedtag->Thrower = new StringTag("Thrower", $this->thrower);
		}
	}

	public function getItem(): ItemItem{
		return $this->item;
	}

	public function canCollideWith(Entity $entity): bool{
		return false;
	}

	public function canBeCollidedWith() : bool{
		return false;
	}

	public function getPickupDelay(): int{
		return $this->pickupDelay;
	}

	public function setPickupDelay(int $delay): void{
		$this->pickupDelay = $delay;
	}

	public function getOwner(): string{
		return $this->owner;
	}

	public function setOwner(string $owner): void{
		$this->owner = $owner;
	}

	public function getThrower(): string{
		return $this->thrower;
	}

	public function setThrower(string $thrower): void{
		$this->thrower = $thrower;
	}

	public function spawnTo(Player $player): void{
		parent::spawnTo($player);

		$pk = new AddItemEntityPacket();
		$pk->eid = $this->getId();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = $this->motionX;
		$pk->speedY = $this->motionY;
		$pk->speedZ = $this->motionZ;
		$pk->item = $this->getItem();
		$player->dataPacket($pk);

		$this->sendData($player);
	}
}
