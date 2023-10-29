<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\entity;

use pocketmine\event\entity\EntityCombustByEntityEvent;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\ProjectileHitEvent;
use pocketmine\item\Potion;
use pocketmine\level\Level;
use pocketmine\level\MovingObjectPosition;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\nbt\tag\ByteTag;

abstract class Projectile extends Entity{

	const DATA_SHOOTER_ID = 17;

	protected float $damage = 0.0;
	protected int $maxDeadTicks = 0;

	public bool $hadCollision = false;

	public function __construct(Level $level, CompoundTag $nbt, Entity $shootingEntity = null){
		parent::__construct($level, $nbt);
		if($shootingEntity !== null){
			$this->setOwningEntity($shootingEntity);
		}
	}

	 public function attack(EntityDamageEvent $source): bool{
		if($source->getCause() === EntityDamageEvent::CAUSE_VOID){
			return parent::attack($source);
		}
		return false;
	}

	protected function initEntity(){
		parent::initEntity();

		$this->setMaxHealth(1);
		$this->setHealth(1);
		if(isset($this->namedtag->Age)){
			$this->age = $this->namedtag["Age"];
		}

		if(isset($this->namedtag->damage)){
			$this->damage = $this->namedtag["damage"];
		}

		if(isset($this->namedtag->HadCollision)){
			$this->hadCollision = $this->namedtag["HadCollision"] > 0 ? true : false;
		}
	}

	public function canCollideWith(Entity $entity){
		return ($entity instanceof Living or $entity instanceof Vehicle) and !$this->isCollided;
	}

	public function getResultDamage(): int{
		return (int) ceil(sqrt($this->motionX ** 2 + $this->motionY ** 2 + $this->motionZ ** 2) * $this->damage);
	}

	public function onCollideWithEntity(Entity $entity){
		$this->server->getPluginManager()->callEvent(new ProjectileHitEvent($this));

		$damage = $this->getResultDamage();

		if($this->getOwningEntity() === null){
			$ev = new EntityDamageByEntityEvent($this, $entity, EntityDamageEvent::CAUSE_PROJECTILE, $damage);
		}else{
			$ev = new EntityDamageByChildEntityEvent($this->getOwningEntity(), $this, $entity, EntityDamageEvent::CAUSE_PROJECTILE, $damage);
		}

		if($entity->attack($ev)){
			if($this instanceof Arrow and $this->getPotionId() != 0){
				foreach(Potion::getEffectsById($this->getPotionId() - 1) as $effect){
					$entity->addEffect($effect->setDuration($effect->getDuration()));
				}
			}
		}

		$this->hadCollision = true;

		if($this->fireTicks > 0){
			$ev = new EntityCombustByEntityEvent($this, $entity, 5);
			$this->server->getPluginManager()->callEvent($ev);
			if(!$ev->isCancelled()){
				$entity->setOnFire($ev->getDuration());
			}
		}

		$this->close();
	}

	public function canBeCollidedWith(): bool{
		return false;
	}

	public function getBaseDamage(): float{
		return $this->damage;
	}

	public function setBaseDamage(float $damage): void{
		$this->damage = $damage;
	}

	protected function onHit(ProjectileHitEvent $event) : void{

	}

	public function saveNBT(){
		parent::saveNBT();

		$this->namedtag->Age = new ShortTag("Age", $this->age);
		$this->namedtag->damage = new DoubleTag("damage", $this->damage);
		$this->namedtag->HadCollision = new ByteTag("HadCollision", $this->hadCollision ? 1 : 0);
	}

	protected function applyDragBeforeGravity() : bool{
		return true;
	}

	public function onUpdate(int $currentTick): bool{
		if($this->closed or !parent::onUpdate($currentTick)){
			return false;
		}

		if($this->hasMovementUpdate() or !$this->hadCollision){
			$list = $this->getLevel()->getCollidingEntities($this->boundingBox->expandedCopy(0.1, 0.1, 0.1), $this);
			foreach($list as $entity){
				if($entity->getId() === $this->getOwningEntityId() and $this->age < 20){
					continue;
				}

				$this->onCollideWithEntity($entity);
				return false;
			}

			if($this->isCollided and !$this->hadCollision){ //Collided with a block
				$this->hadCollision = true;

				$this->motionX = 0;
				$this->motionY = 0;
				$this->motionZ = 0;

				$bb = $this->boundingBox->expandedCopy(0.05, 0.05, 0.05);
				$minX = (int) floor($bb->minX);
				$minY = (int) floor($bb->minY);
				$minZ = (int) floor($bb->minZ);
				$maxX = (int) floor($bb->maxX);
				$maxY = (int) floor($bb->maxY);
				$maxZ = (int) floor($bb->maxZ);

				for($z = $minZ; $z <= $maxZ; ++$z){
					for($x = $minX; $x <= $maxX; ++$x){
						for($y = $minY; $y <= $maxY; ++$y){
							$block = $this->getLevel()->getBlockAt($x, $y, $z);
							if($block->hasEntityCollision()){
								$block->onEntityCollide($this);
								$this->close();
								return false;
							}
						}
					}
				}

				$this->onHit(new ProjectileHitEvent($this));
			}elseif(!$this->isCollided and $this->hadCollision){ //Previously collided with block, but block later removed
				$this->hadCollision = false;
			}

			if(!$this->hadCollision or abs($this->motionX) > self::MOTION_THRESHOLD or abs($this->motionY) > self::MOTION_THRESHOLD or abs($this->motionZ) > self::MOTION_THRESHOLD){
				$f = sqrt(($this->motionX ** 2) + ($this->motionZ ** 2));
				$this->yaw = (atan2($this->motionX, $this->motionZ) * 180 / M_PI);
				$this->pitch = (atan2($this->motionY, $f) * 180 / M_PI);
			}
		}

		return !($this->hadCollision and $this->isCollided);
	}
}
