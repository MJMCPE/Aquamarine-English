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

namespace pocketmine\entity\monster;

use pocketmine\entity\monster\walking\Enderman;
use pocketmine\entity\monster\jumping\MagmaCube;
use pocketmine\entity\WalkingEntity;
use pocketmine\block\Water;
use pocketmine\entity\Effect;
use pocketmine\entity\Entity;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\Timings;
use pocketmine\math\Math;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\Server;

abstract class WalkingMonster extends WalkingEntity implements Monster{

	protected $attackDelay = 0;
	protected $waterTick = 0;
	protected $agrDistance = 20;

	public abstract function attackEntity(Entity $player);

	public abstract function canDoAgr(Entity $entity): bool;

	public function hasHeadBlock(): bool{
		return $this->getLevel()->getHighestBlockAt($this->getFloorX(), $this->getFloorZ()) > $this->getY();
	}

	public function getAgrDistance(): int{
		return $this->agrDistance;
	}

	public function pickTarget(){
		$entities = [];
		foreach($this->getLevel()->getEntities() as $entity){
			if($this->distance($entity) <= $this->getAgrDistance()){
				if($this->canDoAgr($entity)){
					$entities[$this->distance($entity)] = $entity;
				}
			}
		}
		if(count($entities > 0)){
			ksort($entities);
			return array_shift($entities);
		}
		return null;
	}

	public function attack($damage, EntityDamageEvent $source){
		if($source instanceof EntityDamageByEntityEvent){
			$this->setTarget($source->getDamager());
		}
		parent::attack($damage, $source);
	}

	public function tryFollowTarget(){
		$target = $this->getTarget();
		if($target instanceof Entity){
			$this->setMoveState(WalkingEntity::MOVE_STATE_FOLLOW_TARGET);
			if($target instanceof Player and !$this->canDoAgr($target)){
				$this->setMoveState(WalkingEntity::MOVE_STATE_WALKING);
				return;
			}
			$this->attackEntity($target);
			if($target->getHealth() <= 0){
				$this->setTarget(null);
			}
		}else{
			$newTarget = $this->pickTarget();
			if($newTarget instanceof Entity){
				$this->setTarget($newTarget);
			}
		}
	}

	public function entityBaseTick($tickDiff = 1, $EnchantL = 0){
		$hasUpdate = parent::entityBaseTick($tickDiff);

		if($this instanceof Enderman or $this instanceof MagmaCube){
			if($this->level->getBlock(new Vector3(Math::floorFloat($this->x), (int) $this->y, Math::floorFloat($this->z))) instanceof Water){
				$ev = new EntityDamageEvent($this, EntityDamageEvent::CAUSE_DROWNING, 2);
				$this->attack($ev->getFinalDamage(), $ev);
			}
		}else{
			if(!$this->hasEffect(Effect::WATER_BREATHING) and $this->isInsideOfWater()){
				$hasUpdate = true;
				$airTicks = $this->getDataProperty(self::DATA_AIR) - $tickDiff;
				if($airTicks <= -20){
					$airTicks = 0;
					$ev = new EntityDamageEvent($this, EntityDamageEvent::CAUSE_DROWNING, 2);
					$this->attack($ev->getFinalDamage(), $ev);
				}
				$this->setDataProperty(self::DATA_AIR, self::DATA_TYPE_SHORT, $airTicks);
			}else{
				$this->setDataProperty(self::DATA_AIR, self::DATA_TYPE_SHORT, 300);
			}
		}

		return $hasUpdate;
	}

}
