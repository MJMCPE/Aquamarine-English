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

class PanicBehavior extends StrollBehavior{

  public function __construct(Creature $entity, $speed = 1.5){
    parent::__construct($entity, 120, $speed);
  }

  public function shouldStart() : bool{
    return $this->entity->getLastDamageCause() != null;
  }

  public function onStart(){

  }

  public function onTick(){
    if(mt_rand(0, 20) === 0){
      $this->entity->yaw += mt_rand(-120, 120);
    }
    parent::onTick();
  }

  public function onEnd(){
  	parent::onEnd();
  	$this->entity->setLastDamageCause(null);
  }
}
