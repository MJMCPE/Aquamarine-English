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

namespace pocketmine\entity\animal;

use pocketmine\entity\WalkingEntity;
use pocketmine\entity\Effect;
use pocketmine\entity\Entity;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\Timings;
use pocketmine\math\Vector3;
use pocketmine\Player;

abstract class WalkingAnimal extends WalkingEntity implements Animal{

	protected $waterTick = 0;
	public $agrDistance = 40;

	public abstract function canDoAgr(Entity $entity): bool;

	public function getSpeed(){
		return 0.7;
	}

	public function getAgrDistance(): int{
		return $this->agrDistance;
	}

	public function pickTarget(){
		$entities = [];
		foreach($this->getLevel()->getPlayers() as $entity){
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
		//TODO: Сделать страх
		parent::attack($damage, $source);
	}

	public function tryFollowTarget(){
		$target = $this->getTarget();
		if($target instanceof Player and $this->canDoAgr($target)){
			$this->setMoveState(WalkingEntity::MOVE_STATE_FOLLOW_TARGET);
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

		if(!$this->hasEffect(Effect::WATER_BREATHING) && $this->isInsideOfWater()){
			$hasUpdate = true;
			$airTicks = $this->getDataProperty(self::DATA_AIR) - $tickDiff;
			if($airTicks <= -20){
				$airTicks = 0;
				$ev = new EntityDamageEvent($this, EntityDamageEvent::CAUSE_DROWNING, 2);
				$this->attack($ev->getFinalDamage(), $ev);
			}
			$this->setDataProperty(Entity::DATA_AIR, Entity::DATA_TYPE_SHORT, $airTicks);
		}else{
			$this->setDataProperty(Entity::DATA_AIR, Entity::DATA_TYPE_SHORT, 300);
		}

		return $hasUpdate;
	}
}
