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
 * @author - MaruselPlay, LoRd
 * @link https://vk.ru/maruselplay
 * @link https://vk.ru/MisterLoRdIk
 * @link https://github.com/MaruselPlay
 * @link https://github.com/MisterLoRd054
 *
 */

declare(strict_types=1);

namespace pocketmine\entity;

use pocketmine\item\Item as ItemItem;
use pocketmine\item\ItemIds;
use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\block\Water;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\SetEntityLinkPacket;
use pocketmine\Player;

class Boat extends Vehicle{
	
	public const int NETWORK_ID = 90;

	private bool $gravityEnabled = true;
	private ?Entity $passenger = null;

	public float $height = 0.5;
	public float $width = 1.4;

	protected float $baseOffset = 0.365;
	protected int $maxDeadTicks = 0;

	protected int $WoodID = 0;

	public function __construct(Level $level, CompoundTag $nbt){
		if(!isset($nbt->WoodID)){
			$nbt->WoodID = new IntTag("WoodID", 0);
		}
		parent::__construct($level, $nbt);
		$this->setDataProperty(self::DATA_VARIANT, self::DATA_TYPE_INT, $this->getWoodID());
	}

	public function initEntity(): void{
		$this->setMaxHealth(40);
		$this->setHealth($this->getMaxHealth());
		parent::initEntity();
	}

	public function attack(EntityDamageEvent $source): bool{
		if(!$source->isCancelled()){
			$source->setDamage($source->getDamage() + 1);
			parent::attack($source);
			$this->setVehicleHealth($this->getHealth());
			$this->performHurtAnimation();
			if($source instanceof EntityDamageByEntityEvent) {
				$damager = $source->getDamager();
	
				$this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_ATTACK_NODAMAGE, 319);

				$flag = ($damager instanceof Player and $damager->isCreative());
				if($flag or $this->getHealth() <= 0){
					$this->close();
					if(!$flag){
						foreach($this->getDrops() as $item){
							$this->getLevel()->dropItem($this, $item);
						}
					}
				}
			}
		}
		return true;
	}

	public function getPassenger(): ?Entity{
		return $this->passenger;
	}

	public function getWoodID(): int{
		return (int) $this->namedtag["WoodID"];
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
		if($this->closed){
			return false;
		}

		if($this->linkedEntity !== null){
			$this->setForceMovementUpdate();
		}

		if($this->linkedEntity === null and $this->isAlive()){
			$this->doCollisionKnockback();
		}

		return parent::entityBaseTick($tickDiff);
	}

	protected function applyGravity(){
		if($this->linkedEntity !== null){
			if($this->level->getBlockAt((int) floor($this->x), (int) floor($this->y + 0.5), (int) floor($this->z)) instanceof Water){
				$this->motionY = 0.05;
			}else{
				if($this->level->getBlockAt((int) floor($this->x), (int) floor($this->y - 0.3), (int) floor($this->z)) instanceof Water){
					if($this->motionY < 0){
						$this->motionY = 0.0;
					}
				}else{
					parent::applyGravity();
				}
			}
		}else{
			if($this->level->getBlockAt((int) floor($this->x), (int) floor($this->y + 0.6), (int) floor($this->z)) instanceof Water){
				$this->motionY = 0.05;
			}else{
				if($this->level->getBlockAt((int) floor($this->x), (int) floor($this->y + 0.35), (int) floor($this->z)) instanceof Water){
					if($this->motionY < 0){
						$this->motionY = 0.0;
					}
				}else{
					parent::applyGravity();
				}
			}
		}
	}

	protected function tryChangeMovement(): void{
		$friction = 1 - $this->drag;

		if($this->applyDragBeforeGravity()){
			$this->motionY *= $friction;
		}

		$this->applyGravity();

		if(!$this->applyDragBeforeGravity()){
			$this->motionY *= $friction;
		}

		if($this->onGround){
			$friction *= $this->level->getBlock($this->floor()->subtract(0, 1, 0))->getFrictionFactor();
		}elseif($this->isInsideOfWater()){
			$friction *= 0.8;
		}

		$this->motionX *= $friction;
		$this->motionZ *= $friction;
	}

	public function doCollisionKnockback(): void{
		foreach($this->getLevel()->getCollidingEntities($this->getBoundingBox()->expandedCopy(0.12, 0.12, 0.12), $this) as $entity){
			if($entity instanceof Living or $entity instanceof Vehicle){
				$this->collisionKnockback($entity, 0.02);
			}
		}
	}

	public function canRide(): bool{
		return $this->isAlive() and ($this->linkedEntity === null or $this->passenger === null);
	}

	public function mount(Entity $rider): void{
		if($this->linkedEntity !== null and $this->passenger !== null){
			return;
		}

		$rider->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_RIDING, true);
		if($this->linkedEntity === null){
			$pk = SetEntityLinkPacket::create($this->getId(), $rider->getId(), SetEntityLinkPacket::TYPE_RIDE);
			$seatPosition = [0, 1.02, 0];
			$this->linkedEntity = $rider;
		}else{
			$pk = SetEntityLinkPacket::create($this->getId(), $rider->getId(), SetEntityLinkPacket::TYPE_PASSENGER);
			$seatPosition = [-0.6, 1.02, 0];
			$this->passenger = $rider;
		}
		$rider->linkedEntity = $this;
		$rider->setDataProperty(self::DATA_RIDER_SEAT_POSITION, self::DATA_TYPE_VECTOR3F, $seatPosition);
		$this->broadcastPacketToViewers($pk);

		$rider->setDataProperty(self::DATA_RIDER_ROTATION_LOCKED, self::DATA_TYPE_BYTE, 1);
		$rider->setDataProperty(self::DATA_RIDER_MAX_ROTATION, self::DATA_TYPE_FLOAT, 90.0);
		$rider->setDataProperty(self::DATA_RIDER_MIN_ROTATION, self::DATA_TYPE_FLOAT, -90.0);
	}

	public function dismount(Entity $rider): void{
		$rider->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_RIDING, false);

		$pk = SetEntityLinkPacket::create($this->getId(), $rider->getId(), SetEntityLinkPacket::TYPE_REMOVE);
		$this->broadcastPacketToViewers($pk);

		$rider->linkedEntity = null;

		$rider->setDataProperty(self::DATA_RIDER_ROTATION_LOCKED, self::DATA_TYPE_BYTE, 0);
		$rider->setDataProperty(self::DATA_RIDER_MAX_ROTATION, self::DATA_TYPE_FLOAT, 360.0);
		$rider->setDataProperty(self::DATA_RIDER_MIN_ROTATION, self::DATA_TYPE_FLOAT, 0.0);

		if($this->passenger !== null and $rider->getId() === $this->linkedEntity->getId()){
			$passenger = $this->passenger;
			$this->passenger = null;
			$this->linkedEntity = null;
			$this->mount($passenger);
			return;
		}

		if($this->linkedEntity !== null and $rider->getId() === $this->linkedEntity->getId()){
			$this->linkedEntity = null;
		}

		if($this->passenger !== null and $rider->getId() === $this->passenger->getId()){
			$this->passenger = null;
		}
	}

	public function getDrops(): array{
		return [
			ItemItem::get(ItemIds::BOAT, 0, 1)
		];
	}
}
