<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity;

use pocketmine\entity\Creature;
use pocketmine\math\{Math, Vector3};
use pocketmine\network\mcpe\protocol\MoveEntityPacket;
use pocketmine\network\mcpe\protocol\EntityEventPacket;
use pocketmine\block\Block;
use pocketmine\block\Air;
use pocketmine\block\Liquid;
use pocketmine\network\Network;
use pocketmine\level\particle\BubbleParticle;
use pocketmine\entity\{Player, Entity, Living};
use pocketmine\math\AxisAlignedBB;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\Timings;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\Server;

abstract class WalkingEntity extends BaseEntity{

	protected $target = null;
  protected $movePos = null;
  protected $lookingTarget = null;
	protected $knockback;
	protected $agitation;
	protected $damager = null;
	protected $collide = 0;
  protected $speed = 0.0515;
	protected $collider = null;
  protected $move;
	protected $gravity = 0.08;
  protected $inWaterTicks;
  protected $moveState = 0;

  public $mooving = false;

	const MOVE_STATE_STILL = 0;
	const MOVE_STATE_WALKING = 1;
	const MOVE_STATE_FOLLOW_TARGET = 2;
	const MOVE_STATE_LOOK_AT_PLAYER = 3;

	public function entityBaseTick($tickDiff = 1, $EnchantL = 0) {
		$hasUpdate = parent::entityBaseTick($tickDiff, $EnchantL);
		if(!$this->isClosed() and $this->isAlive()){
			Timings::$entityProccessMove->startTiming();
			if($this->getLevel()->getServer()->isMobsEnabled() and $this->mooving){
				$this->processMove();
			}
			Timings::$entityProccessMove->stopTiming();
		}
		return $hasUpdate;
	}

	public function isKnockBack() : bool{
		return $this->knockback > 0;
	}

	public function isSwimming() : bool{
		return $this->inWaterTicks > 0;
	}

	public function isCollide() : bool{
		return $this->collide > 0;
	}

	public function isAgitation() : bool{
		return $this->agitation > 0;
	}

	public function setAgitation(int $ticks){
		$this->agitation = $ticks;
	}

	public function setMovePosition($value){
		$this->movePos = $value;
	}

	public function getMovePosition(){
		return $this->movePos;
	}

	public function setTarget($value){
		$this->target = $value;
	}

	public function getTarget(){
		return $this->target;
	}

	public function getMoveState(): int{
		return $this->moveState;
	}

	public function setMoveState(int $state){
		$this->moveState = $state;
	}

	public function processMove(){
		if($this->insideOfWater()){
	   	$this->inWaterTicks = 10;
		}

		if($this->isSwimming()) {
			$this->inWaterTicks--;
		}

	  if($this->isAgitation()){
	    $this->agitation--;
	  }
	  if($this->isCollide()){
	   	$this->collide--;
	  }
	  if($this->isKnockBack()){
	  	$this->knockback--;
	  }

		$this->tryFollowTarget();

		if($this->isImmobile()){
			//print_r($this->getName() . " is Immobile\n");
			return;
		}

		foreach($this->getLevel()->getCollidingEntities($this->getBoundingBox()->expandedCopy(0.15, 0.15, 0.15), $this) as $entity){
			if($entity instanceof Living or $entity instanceof Human){
			 $deltaX = $this->x - $entity->x;
			 $deltaZ = $this->z - $entity->z;
			 if($this->collisionKnockback($entity, 0.1) != false){
				 $this->move($this->motionX, $this->motionY, $this->motionZ);
				 if(mt_rand(0, 20) == 1){
					 $this->setMoveState(WalkingEntity::MOVE_STATE_STILL);
				 }
				 return;
			 }
 		 	}
 	 	}

		if($this->checkKnockBack()){
			return;
		}

		$this->doGravity();

		switch($this->getMoveState()){
			case WalkingEntity::MOVE_STATE_LOOK_AT_PLAYER:
				if($this->lookingTarget instanceof Player){
					if(mt_rand(0, 8) == 1){
						$this->lookingTarget = null;
					}else{
						$this->lookAt($this, $this->lookingTarget);
					}
				}else{
					foreach($this->getLevel()->getPlayers() as $player){
						if($this->distance($player) < 5){
							$players[] = $player;
						}
					}
					if(count($players) > 0){
						$player = $players[array_rand($players)];
						$this->lookingTarget = $player;
						$this->lookAt($this, $player);
					}
				}
			case WalkingEntity::MOVE_STATE_STILL:
				if(mt_rand(0, 16) == 1){
					$this->setMoveState(WalkingEntity::MOVE_STATE_LOOK_AT_PLAYER);
				}elseif(mt_rand(0, 24) == 1){
					$this->setMoveState(WalkingEntity::MOVE_STATE_WALKING);
				}
			break;
			case WalkingEntity::MOVE_STATE_WALKING:
				$this->normalWalking();
			break;
			case WalkingEntity::MOVE_STATE_FOLLOW_TARGET:
				if($this->getTarget() instanceof Entity){
					$this->moveTo($this->getTarget(), true);
				}else{
					$this->setMoveState(WalkingEntity::MOVE_STATE_WALKING);
				}
			break;
		}
	}

	public function checkKnockBack(): bool{
		if($this->isKnockBack()){
			$this->move($this->motionX, $this->motionY, $this->motionZ);
			return true;
		}
		return false;
	}

	public function doGravity(){
		$block = $this->level->getBlock(new Vector3(Math::floorFloat($this->x), Math::floorFloat($this->y - 1), Math::floorFloat($this->z)));
		if($block instanceof Air or !$block->isSolid()){
			$motionY = -$this->gravity * 8;
		}else{
			$motionY = -$this->gravity * 4;
		}

		if($this->isSwimming()){
	   $motionY = 0.084;
	  }

		if($this->getMoveState() != WalkingEntity::MOVE_STATE_WALKING and $this->getMoveState() != WalkingEntity::MOVE_STATE_FOLLOW_TARGET){
			if($motionY != null){
				$this->move(0, $motionY, 0);
			}
		}
	}

	public function normalWalking(){
		if($this->getMovePosition() instanceof Vector3){
			$this->moveTo($this->getMovePosition());
			return;
		}
		if(mt_rand(0, 4) == 1){
			$this->setMoveState(WalkingEntity::MOVE_STATE_STILL);
		}

		$x = mt_rand(0, 15);
		$z = mt_rand(0, 15);
		$randomPos = new Vector3($this->getX() + (mt_rand(0, 1) ? $x : -$x), $this->getY(), $this->getZ() + (mt_rand(0, 1) ? $z : -$z));
		$randomPos->y = $this->level->getHighestBlockAt((int) $randomPos->getX(), (int) $randomPos->getZ());

		$this->setMovePosition($randomPos);
	}

	public function moveTo($to, $lookAt = false){
	  $finalX = $to->x - $this->x;
	  $finalZ = $to->z - $this->z;
	  if($finalX ** 2 + $finalZ ** 2 <= 1){
			if($this->getMoveState() != WalkingEntity::MOVE_STATE_FOLLOW_TARGET){
				$this->setMovePosition(null);
				return;
			}
	  }
	  $diff = abs($finalX) + abs($finalZ);
	  $this->motionX = ($this->isSwimming() ? $this->getSpeed() / 2 : $this->getSpeed()) * 0.15 * ($finalX / $diff);
	  $this->motionZ = ($this->isSwimming() ? $this->getSpeed() / 2 : $this->getSpeed()) * 0.15 * ($finalZ / $diff);
		$this->yaw = -atan2($this->motionX, $this->motionZ) * 180 / M_PI;

		$block = $this->level->getBlock(new Vector3(Math::floorFloat($this->x + $this->motionX), Math::floorFloat($this->y - 1), Math::floorFloat($this->z + $this->motionZ)));
		if($block instanceof Air or !$block->isSolid()){
			$this->motionY = -$this->gravity * 8;
		}else{
			$this->motionY = -$this->gravity * 4;
		}

		$v = $this->getDirectionVector();
		$block = $this->level->getBlock(new Vector3($this->x + ($v->x / 2), $this->y, $this->z + ($v->z / 2)));
		if($block->isSolid()){
			$block = $this->level->getBlock(new Vector3($this->x + $v->x, $this->y + 1, $this->z + $v->z));
	    $blocks = array(85, 183, 184, 185, 186, 187);
			if(!$block->isSolid() and !in_array($block->getId(), $blocks)){
				if($this->motionY <= 0){
					$this->jump(); //jump
				}
			}else{
				if($this->getMoveState() != WalkingEntity::MOVE_STATE_FOLLOW_TARGET){
					$this->setMovePosition(null);
					return;
				}
			}
		}

	  //$angle = atan2($to->z - $this->z, $to->x - $this->x);
	  //$this->yaw = (($angle * 180) / M_PI) - 90;
		if($lookAt){
			$horizontal = sqrt(($to->x - $this->x) ** 2 + ($to->z - $this->z) ** 2);
			$vertical = $to->y - $this->y;
			$this->pitch = -atan2($vertical, $horizontal) / M_PI * 180; //negative is up, positive is down
		}else{
			$this->pitch = 0;
		}
	  if($this->isSwimming()){
	   $this->motionY = 0.084;
	  }

	 	$this->move($this->motionX, $this->motionY, $this->motionZ);
	}
}
