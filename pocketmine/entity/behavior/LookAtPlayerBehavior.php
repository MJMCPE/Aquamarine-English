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

class LookAtPlayerBehavior extends Behavior{

  public $duration = 0;
  public $player;
  public $lookDistance = 0;

  public function getName() : string{
    return "LookAtPlayer";
  }

  public function __construct(Creature $entity, float $lookDistance = 6.0){
    parent::__construct($entity);
    $this->lookDistance = $lookDistance;
    $this->duration = 200 + mt_rand(0, 200);
  }

  public function onStart(){
    
  }

  public function shouldStart() : bool{
    $shouldStart = mt_rand(0, 50) === 0 and $this->entity->currentBehavior === null;
    if(!$shouldStart) return false;

    $players = $this->entity->level->getPlayers();

    foreach($players as $p){
      if($this->entity->distance($p) < $this->lookDistance and !$p->isSpectator()){
        $this->player = $p;
        break;
      }
    }

    if($this->player == null) return false;
    return true;
  }

  public function canContinue() : bool{
    return $this->duration-- > 0;
  }

  public function onTick(){
    $this->entity->lookAt($this->player);
    $this->entity->updateMovement();
  }

  public function onEnd(){
    $this->player = null;
    $this->entity->pitch = 0;
    $this->entity->updateMovement();
    $this->duration = 200 + mt_rand(0, 200);
  }
}
