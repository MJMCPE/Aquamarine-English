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
use pocketmine\entity\{Entity, Living, Human};
use pocketmine\math\AxisAlignedBB;
use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\event\Timings;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\Server;
use pocketmine\Player;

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
	protected float $gravity = 0.08;
  protected $inWaterTicks;
  protected $moveState = 0;
  protected $moveTick = 0;

	const MOVE_STATE_STILL = 0;
	const MOVE_STATE_WALKING = 1;
	const MOVE_STATE_FOLLOW_TARGET = 2;
	const MOVE_STATE_LOOK_AT_PLAYER = 3;

	public function entityBaseTick($tickDiff = 1, $EnchantL = 0) {
		$hasUpdate = parent::entityBaseTick($tickDiff, $EnchantL);
		if(!$this->isClosed() and $this->isAlive()){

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

			Timings::$entityProccessMove->startTiming();
			if($this->getLevel()->getServer()->isMobsEnabled() and $this->isMoving() and $this->moveTick > 0){
				$this->processMove();
				$this->moveTick = 0;
			}elseif($this->moveTick <= 0){
				$this->moveTick++;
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
		if($this->linkedEntity !== null){
			return;
		}
		
		$this->tryFollowTarget();

		if($this->isImmobile()){
			return;
		}

		if($this->checkCollision()){
			return;
		}

		if(!$this->isKnockBack()){
			switch($this->getMoveState()){
				case WalkingEntity::MOVE_STATE_LOOK_AT_PLAYER:
					if($this->lookingTarget instanceof Player){
						if(mt_rand(0, 8) == 1){
							$this->lookingTarget = null;
						}else{
							$this->lookAt($this, $this->lookingTarget);
						}
					}else{
						$players = [];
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

		$this->doGravity();
		$this->move($this->motionX, $this->motionY, $this->motionZ);
	}

	public function checkCollision(): bool{
		$collision = false;
		foreach($this->getLevel()->getCollidingEntities($this->getBoundingBox()->expandedCopy(0.15, 0.15, 0.15), $this) as $entity){
			if($entity instanceof Living or $entity instanceof Human){
				$this->collisionKnockback($entity, 0.2);
				$this->move($this->motionX, 0, $this->motionZ);
				if(mt_rand(0, 20) == 1){
					$this->setMoveState(WalkingEntity::MOVE_STATE_STILL);
				}
				$collision = true;
			}
		}
		return $collision;
	}

	public function doGravity(){
		if($this->isSwimming()){
			$this->motionY = 0.084;
	  }
		$friction = 1 - $this->drag;
		if($this->onGround and (abs($this->motionX) > 0.00001 or abs($this->motionZ) > 0.00001)){
			$friction = $this->getLevel()->getBlock($this->temporalVector->setComponents((int) floor($this->x), (int) floor($this->y - 1), (int) floor($this->z) - 1))->getFrictionFactor() * $friction;
		}

		$this->motionX *= $friction;
		$this->motionZ *= $friction;

		if(!$this->isKnockBack()){
			if($this->onGround){
				$this->motionY = 0;
			}else{
				$this->motionY -= $this->gravity * 2;
			}
		}
		/*$block = $this->level->getBlock(new Vector3(Math::floorFloat($this->x), Math::floorFloat($this->y - 1), Math::floorFloat($this->z)));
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
		}*/
	}

	public function normalWalking(){
		if($this->getMovePosition() instanceof Vector3){
			if(mt_rand(0, 30) === 1){
				$this->setMovePosition(null);
			}else{
				$this->moveTo($this->getMovePosition());
				return;
			}
		}
		if(mt_rand(0, 4) === 1){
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
			if($this->getMoveState() !== WalkingEntity::MOVE_STATE_FOLLOW_TARGET){
				$this->setMovePosition(null);
				return;
			}
		}else{
			$v = $this->getDirectionVector();
			$pos = new Vector3($this->x + $v->x, $this->y, $this->z + $v->z);
			$block = $this->level->getBlock($pos);
			$blocks = [85, 183, 184, 185, 186, 187];
			$isJump = false;
			if($block->isSolid() and !in_array($block->getId(), $blocks)){
				$blockUp = $block->up(1);
				if(!$blockUp->isSolid()){
					if($this->motionY <= 0){
						$this->jump(); //jump
						$isJump = true;
					}
				}else{
					if($this->getMoveState() !== WalkingEntity::MOVE_STATE_FOLLOW_TARGET){
						$this->setMovePosition(null);
						return;
					}
				}
			}

			$diff = abs($finalX) + abs($finalZ);
			if($this->isSwimming() or $isJump){
				$this->motionX = $this->getSpeed() / 2 * 0.15 * ($finalX / $diff);
			  $this->motionZ = $this->getSpeed() / 2 * 0.15 * ($finalZ / $diff);
			}else{
				$this->motionX = $this->getSpeed() * 0.15 * ($finalX / $diff);
				$this->motionZ = $this->getSpeed() * 0.15 * ($finalZ / $diff);
			}
			$this->yaw = -atan2($this->motionX, $this->motionZ) * 180 / M_PI;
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
	}
}
