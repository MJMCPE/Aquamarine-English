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

namespace pocketmine\entity\behavior;

use pocketmine\Player;
use pocketmine\entity\Creature;
use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\entity\hostile\Creeper;
use pocketmine\entity\hostile\Hostile;
use pocketmine\entity\neutral\Neutral;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\math\Vector3;
use pocketmine\block\Air;
use pocketmine\block\Water;

class AngerBehavior extends Behavior{

  public float $speed;
  public int $argTime;
  public ?Living $target = null;

  public function __construct(Creature $entity, float $speed = 1.5){
    parent::__construct($entity);

    $this->speed = $speed;
  }

  public function getName(): string{
    return "Anger";
  }

  public function getTarget(): ?Living{
    return $this->target;
  }

  public function onStart(){
    $this->entity->setDataFlag(Entity::DATA_FLAGS, Entity::DATA_FLAG_ANGRY, true);
  }

  public function getLastDamager(): ?Living{
    $cause = $this->entity->getLastDamageCause();
    if($cause instanceof EntityDamageByEntityEvent){
      $damager = $cause->getDamager();
      if($damager instanceof Living and $damager->isAlive() and $damager->distance($this->entity) <= $this->entity->getMaxArgDistance() and (!$damager instanceof Player or $damager->isSurvival())){
        return $damager;
      }
    }
    return null;
  }

  public function shouldStart(): bool{
    $entity = $this->entity;
    if(($damager = $this->getLastDamager()) !== null and (!$damager instanceof Player or $damager->isSurvival())){
      $this->target = $damager;
      $this->argTime = $entity instanceof Hostile ? -1 : 20 * 60 * mt_rand(1, 5);
      return true;
    }
    if($entity instanceof Hostile){
      if(($target = $this->pickTarget()) !== null){
        $this->target = $target;
        $this->argTime = -1;
        return true;
      }
    }
    return false;
  }

  public function pickTarget(): ?Player{
    $entity = $this->entity;
    $targets = [];
    foreach($entity->getLevel()->getPlayers() as $player){
      if(($distance = $entity->distance($player)) <= $entity->getMaxArgDistance()){
        if($player->isSurvival()){
          $targets[floor($distance)] = $player;
        }
      }
    }
    if(count($targets) > 0){
      ksort($targets);
      return array_shift($targets);
    }
    return null;
  }

  public function tryToAttack(Living $entity){
    if($this->entity->attackCooldown <= 0){
      $this->entity->attackCooldown = 20;
      if($this->entity instanceof Creeper){
        $this->entity->setIgnited();
      }
      if($this->entity->getDamage() > 0){
        $event = new EntityDamageByEntityEvent($this->entity, $entity, EntityDamageEvent::CAUSE_ENTITY_ATTACK, $this->entity->getDamage());
        if($entity->attack($event)){
          $this->entity->onAttack($event);
        }
      }
    }
  }

  public function tryToShoot(Living $entity){
    $this->entity->shoot($entity);
  }

  public function canContinue(): bool{
    return $this->target != null and $this->target->isAlive() and $this->target->distance($this->entity) <= $this->entity->getMaxArgDistance() and (!$this->target instanceof Player or $this->target->isSurvival());
  }

  public function onTick(){
    if($this->argTime > 0){
      $this->argTime--;
    }elseif($this->argTime != -1){
      $this->target = null;
      return;
    }

    if(($damager = $this->getLastDamager()) !== null){
      $this->target = $damager;
    }

    $entity = $this->entity;
    if($entity->knockbackTicks > 0){
      $entity->yaw = -atan2($entity->motionX, $entity->motionZ) * 180 / M_PI;
  		$entity->pitch = -atan2($this->target->y - $this->entity->y, sqrt(($this->target->x - $entity->x) ** 2 + ($this->target->z - $entity->z) ** 2)) / M_PI * 180;
      return;
    }
    $finalX = $this->target->x - $entity->x;
	  $finalZ = $this->target->z - $entity->z;
	  $finalY = $this->target->y - $entity->y;
	  if(sqrt($finalX ** 2 + $finalZ ** 2) < $this->entity->getMaxAttackDistance()){
      //$entity->motionX = 0;
      //$entity->motionZ = 0;
      if(sqrt($finalX ** 2 + $finalZ ** 2 + $finalY ** 2) < $this->entity->getMaxAttackDistance()){
        if($entity->isShooting()){
          $this->tryToShoot($this->target);
        }else{
          $this->tryToAttack($this->target);
        }
      }
      $entity->lookAt($this->target);
      $entity->updateMovement();
			return;
		}elseif($entity instanceof Creeper){
      $entity->setIgnited(false);
    }
    $direction = $entity->getDirectionVector();
    $direction->y = 0;
		$position = $entity->getPosition()->add($direction->multiply(0.9));
		$block = $entity->getLevel()->getBlock($position);
    $blockUp = $block->up(1);
    $blockUpUp = $blockUp->up(1);

    if(($block->isSolid() and !in_array($block->getId(), [85, 183, 184, 185, 186, 187])) and !$blockUp->isSolid() and ($entity->getHeight() <= 1 or !$blockUpUp->isSolid())){
      if($entity->motionY <= 0){
        $entity->jump();
      }
    }else{
      $diff = abs($finalX) + abs($finalZ);
      if($entity->wasSwimming()){
  			$entity->motionX = $this->speed / 2 * 0.15 * ($finalX / $diff);
  		  $entity->motionZ = $this->speed / 2 * 0.15 * ($finalZ / $diff);
  		}else{
  			$entity->motionX = $this->speed * 0.15 * ($finalX / $diff);
  			$entity->motionZ = $this->speed * 0.15 * ($finalZ / $diff);
  		}
    }

		$entity->yaw = -atan2($entity->motionX, $entity->motionZ) * 180 / M_PI;
		$entity->pitch = -atan2($this->target->y - $this->entity->y, sqrt(($this->target->x - $entity->x) ** 2 + ($this->target->z - $entity->z) ** 2)) / M_PI * 180;
  }

  public function onEnd(){
    $this->entity->motionX = 0;
    $this->entity->motionZ = 0;
    $this->entity->pitch = 0;
    $this->entity->updateMovement();
    $this->entity->setDataFlag(Entity::DATA_FLAGS, Entity::DATA_FLAG_ANGRY, false);
  }
}
