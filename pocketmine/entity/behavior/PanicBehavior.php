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

  public function __construct(Creature $entity, $speed = 0.25, $speedMultiplier = 0.75){
    parent::__construct($entity, 60, $speed, $speedMultiplier);
  }

  public function shouldStart() : bool{
    return $this->entity->getLastDamageCause() != null;
  }

  public function onEnd(){
  	parent::onEnd();
  	$this->entity->setLastDamageCause(null);
  }
}
