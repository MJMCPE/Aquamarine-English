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
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\Timings;
use pocketmine\math\Math;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\Server;

abstract class WalkingMonster extends WalkingEntity implements Monster{

	protected $attackDelay = 0;
	protected $waterTick = 0;
	protected $agrDistance = 20;
	public $mooving = false;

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
		if(count($entities) > 0){
			ksort($entities);
			return array_shift($entities);
		}
		return null;
	}

	public function attack($damage, EntityDamageEvent $source){
		if($source instanceof EntityDamageByEntityEvent){
			$damager = $source->getDamager();
			if($damager instanceof Player){
				if($this->canDoAgr($damager, true)){
					$this->setTarget($damager);
				}
			}else{
				$this->setTarget($damager);
			}
		}
		parent::attack($damage, $source);
	}

	public function tryFollowTarget(){
		$target = $this->getTarget();
		if($target instanceof Entity and (($target instanceof Player and $this->canDoAgr($target, true)) or !$target instanceof Player)){
			$this->setMoveState(WalkingEntity::MOVE_STATE_FOLLOW_TARGET);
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
		$hasUpdate = parent::entityBaseTick($tickDiff, $EnchantL);

		if($this->attackDelay > 0){
			$this->attackDelay--;
		}

		if($this->isImmobile() and $this->getTarget() != null){
			$this->setImmobile(false);
		}

		if($this->getTarget() instanceof Entity){
			$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_ANGRY, true);
		}else{
			$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_ANGRY, false);
		}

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
