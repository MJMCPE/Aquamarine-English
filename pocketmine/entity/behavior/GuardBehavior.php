<?php

declare(strict_types=1);

namespace pocketmine\entity\behavior;

use pocketmine\entity\hostile\CaveSpider;
use pocketmine\entity\hostile\Creeper;
use pocketmine\entity\hostile\Hostile;
use pocketmine\entity\Living;
use pocketmine\entity\neutral\Spider;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;

/**
 * Iron golem combat: fights back against whoever hurt it, and attacks nearby hostile mobs
 * (zombies, skeletons, spiders, ...). Like vanilla it leaves creepers alone, and it never
 * starts a fight with players or villagers.
 */
class GuardBehavior extends AngerBehavior{

	public function shouldStart(): bool{
		if(parent::shouldStart()){
			return true; // retaliation
		}
		$target = $this->pickMobTarget();
		if($target !== null){
			$this->target = $target;
			$this->argTime = -1;
			return true;
		}
		return false;
	}

	public function pickMobTarget(): ?Living{
		$entity = $this->entity;
		$best = null;
		$bestDistance = PHP_INT_MAX;
		foreach($entity->getLevel()->getNearbyEntities($entity->getBoundingBox()->expandedCopy(16, 8, 16), $entity) as $other){
			if(!($other instanceof Living) or $other->closed or !$other->isAlive() or $other instanceof Creeper){
				continue;
			}
			if(!($other instanceof Hostile or $other instanceof Spider or $other instanceof CaveSpider)){
				continue;
			}
			$d = $other->distanceSquared($entity);
			if($d < $bestDistance){
				$bestDistance = $d;
				$best = $other;
			}
		}
		return $best;
	}

	public function tryToAttack(Living $target){
		if($this->entity->attackCooldown <= 0){
			$this->entity->attackCooldown = 20;
			$event = new EntityDamageByEntityEvent($this->entity, $target, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $this->entity->getDamage());
			if($target->attack($event)){
				$this->entity->onAttack($event);
				// golems toss what they hit into the air
				$m = $target->getMotion();
				$target->setMotion(new Vector3($m->x, 0.45, $m->z));
			}
		}
	}
}
