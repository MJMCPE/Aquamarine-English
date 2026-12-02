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

class StrollBehavior extends Behavior{

	public int $duration;
	public int $timeLeft;
	public float $speed;

	public function __construct(Creature $entity, int $duration = 60, float $speed = 1.5){
		parent::__construct($entity);

		$this->duration = $duration;
		$this->speed = $speed / 10;
		$this->timeLeft = $duration;
	}

	public function getName(): string{
		return "Stroll";
	}

	public function onStart(){

	}

	public function shouldStart(): bool{
		return mt_rand(0, 60) === 0 and $this->entity->currentBehavior === null;
	}

	public function canContinue(): bool{
		return $this->timeLeft-- > 0;
	}

	public function onTick(){
		$entity = $this->entity;
		if($entity->knockbackTicks > 0){
			return;
		}
		$speedFactor = (float) ($this->speed * 0.7 * ($this->entity->isSwimming() ? 0.5 : 1.0));
		$level = $this->entity->getLevel();
		$coordinates = $this->entity->getPosition();
		$direction = $this->entity->getDirectionVector();
		$direction->y = 0;

		$blockDown = $level->getBlock($coordinates->add(0, -1, 0));
		if($blockDown instanceof Water){
			$speedFactor = (float) ($this->speed * 0.7 * 0.5);
		}

		$coord = ($coordinates->add($direction->multiply($speedFactor))->add($direction->multiply(0.8)));

		if(method_exists($entity, "canStrollTo") && !$entity->canStrollTo($coord)){
			$this->onEnd();
			$entity->setCurrentBehavior(new RandomLookaroundBehavior($entity));
			return;
		}
		$block = $level->getBlock($coord);
		$blockUp = $level->getBlock($block->up(1));
		$blockUpUp = $level->getBlock($blockUp->up(1));

		$colliding = $block->isSolid() and $blockUp->isSolid();
		if(!$colliding){
			$motion = $direction->multiply($speedFactor);
			$pm = $entity->getMotion();

			$entity->setMotion($pm->add($motion->x - $pm->x, 0, $motion->z - $pm->z), false);
		}else{
			if(($block->isSolid() and !in_array($block->getId(), [85, 183, 184, 185, 186, 187])) and !$blockUp->isSolid() and ($entity->getHeight() <= 1 or !$blockUpUp->isSolid())){
				if($entity->motionY <= 0){
					$entity->jump();
				}
			}else{
				$this->onEnd();
				$entity->setCurrentBehavior(new RandomLookaroundBehavior($entity));
			}
		}
	}

	public function onEnd(){
		$this->timeLeft = $this->duration;
		$this->entity->motionX = 0;
		$this->entity->motionZ = 0;
	}
}
