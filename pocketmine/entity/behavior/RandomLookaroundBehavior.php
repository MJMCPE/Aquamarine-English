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
 * @link https://github.com/MaruselPlay/Aquamarine-Private
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity\behavior;

use pocketmine\entity\Creature;

class RandomLookaroundBehavior extends Behavior{

  public int $duration = 0;

  public function __construct(Creature $entity){
    parent::__construct($entity);
    $this->duration = 200 + mt_rand(0, 200);
  }

  public function onStart(){

  }

  public function getName() : string{
    return "RandomLookaround";
  }

  public function shouldStart() : bool{
    return mt_rand(0, 50) == 0 and $this->entity->currentBehavior === null;
  }

  public function canContinue() : bool{
    return $this->duration-- > 0;
  }

  public function onTick(){
    if(mt_rand(0, 50) === 0){
      $this->entity->yaw += mt_rand(-120, 120);
      $this->entity->updateMovement();
    }
  }

  public function onEnd(){
    $this->duration = 200 + mt_rand(0, 200);
  }
}
