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

class AngerJumpBehavior extends AngerBehavior{

  public int $jumpCooldown = 0;

  public function getName(): string{
    return "AngerJUmp";
  }

  public function shouldStart(): bool{
    $entity = $this->entity;
    if(($damager = $this->getLastDamager()) !== null and (!$damager instanceof Player or $damager->isSurvival())){
      $this->target = $damager;
      return true;
    }
    if(($target = $this->pickTarget()) !== null){
      $this->target = $target;
      return true;
    }
    return false;
  }

  public function onTick(){
    if(($damager = $this->getLastDamager()) !== null){
      $this->target = $damager;
    }

    $entity = $this->entity;
    $finalX = $this->target->x - $entity->x;
	  $finalZ = $this->target->z - $entity->z;
	  if(sqrt($finalX ** 2 + $finalZ ** 2) < $this->entity->getMaxAttackDistance()){
      $entity->motionX = 0;
      $entity->motionZ = 0;
      $entity->lookAt($this->target);
      $entity->updateMovement();
      $this->tryToAttack($this->target);
			return;
		}

    $blockDown = $entity->getLevel()->getBlock($entity->getPosition()->add(0, -1, 0));
  	if(!$blockDown instanceof Water){
      if($this->jumpCooldown > 0){
        $this->jumpCooldown--;
        $entity->lookAt($this->target);
        if($entity->motionX === 0 or $entity->motionZ === 0){
          $entity->updateMovement();
        }
        return;
      }
      $this->jumpCooldown = 20;
      if($entity->motionY <= 0){
        $entity->motionY += 0.72;
      }
    }

    $direction = $entity->getDirectionVector();
    $direction->y = 0;
		$position = $entity->getPosition()->add($direction->multiply(0.9));
		$block = $entity->getLevel()->getBlock($position);
    $blockUp = $block->up(1);
    $blockUpUp = $blockUp->up(1);

    if(!(($block->isSolid() and !in_array($block->getId(), [85, 183, 184, 185, 186, 187])) and !$blockUp->isSolid())){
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
    $this->jumpCooldown = 0;
    parent::onEnd();
  }
}
