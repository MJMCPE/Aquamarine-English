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

  public $duration = 0;
  public $rotation = 0;

  public function __construct(Creature $entity){
    parent::__construct($entity);
    $this->duration = 20 + rand(0, 20);
    $this->rotation = rand(-180, 180);
  }

  public function getName() : string{
    return "RandomLookaround";
  }

  public function shouldStart() : bool{
    return rand(0, 20) == 0;
  }

  public function canContinue() : bool{
    return $this->duration-- > 0 and abs($this->rotation) > 0;
  }

  public function onTick(){
    $this->entity->yaw += $this->signRot($this->rotation) * 10;
    $this->rotation -= 10;
  }

  public function signRot(int $val){
    if($val > 0) return 1;
    if($val < 0) return -1;

    return 0;
  }

  public function onEnd(){
    $this->duration = 20 + rand(0, 20);
    $this->rotation = rand(-180, 180);
  }
}
