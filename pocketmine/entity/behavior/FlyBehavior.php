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

use pocketmine\entity\Creature;
use pocketmine\math\Vector3;
use pocketmine\block\Air;
use pocketmine\block\Water;

class FlyBehavior extends Behavior{

  public int $duration;
  public int $timeLeft;
  public float $speed;
  public bool $movingDown = false;
  public bool $movingUp = false;

  public function __construct(Creature $entity, int $duration = 60, float $speed = 1.5){
    parent::__construct($entity);

    $this->duration = $duration;
    $this->speed = $speed / 10;
    $this->timeLeft = $duration;
  }

  public function getName(): string{
    return "Fly";
  }

  public function onStart(){

  }

  public function shouldStart(): bool{
    return mt_rand(0, 90) === 0 and $this->entity->currentBehavior === null;
  }

  public function canContinue(): bool{
    return $this->timeLeft-- > 0;
  }

  public function onTick(){
    $speedFactor = ($this->speed * 0.7);
  	$level = $this->entity->getLevel();
  	$direction = $this->entity->getDirectionVector();
  	//$direction->y = 0;
  	$entity = $this->entity;

    $coord = ($this->entity->getPosition()->add($direction->multiply($speedFactor))->add($direction->multiply(0.8)));

  	$block = $level->getBlock($coord);
  	$blockUp = $block->up(1);
    $blockDown = $block->down(1);

  	if($blockDown instanceof Water or $this->movingUp){
      $entity->motionY += 0.2;
      $this->movingDown = false;
    }elseif($blockUp->isSolid() or $this->movingDown){
      $entity->motionY -= 0.2;
      $this->movingUp = false;
    }elseif(mt_rand(0, 30) === 0){
      if(mt_rand(0, 1) === 0){
        $this->movingDown = true;
      }else{
        $this->movingUp = true;
      }
    }

    if(mt_rand(0, 30) === 0){
      $this->movingDown = false;
      $this->movingUp = false;
    }

  	if($block->isSolid()){
  		$motion = $direction->multiply($speedFactor);
  		$pm = $entity->getMotion();

  		$entity->setMotion($pm->add($motion->x - $pm->x, $motion->y - $pm->y, $motion->z - $pm->z), false);
  	}else{
      $this->onEnd();
      $entity->setCurrentBehavior(new RandomLookaroundBehavior($entity));
    }
  }

  public function onEnd(){
    $this->movingUp = false;
    $this->movingDown = false;
    $this->timeLeft = $this->duration;
    $this->entity->motionX = 0;
    $this->entity->motionZ = 0;
  }
}
