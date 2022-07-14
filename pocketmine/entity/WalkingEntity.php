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
	protected $nearby = null;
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

	const MOVE_STATE_STILL = 0;
	const MOVE_STATE_WALKING = 1;
	const MOVE_STATE_FOLLOW_TARGET = 2;
	const MOVE_STATE_LOOK_AT_PLAYER = 3;

	public function entityBaseTick($tickDiff = 1, $EnchantL = 0) {
		if(!$this->isClosed() and $this->isAlive()){
			Timings::$entityProccessMove->startTiming();
			$this->processMove();
			Timings::$entityProccessMove->stopTiming();
		}
		return parent::entityBaseTick($tickDiff, $EnchantL);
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

	public function setCollider($key){
		$this->collider = $key;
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

	public function setNearPlayer($value){
		$this->nearby = $value;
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

		$this->doGravity();

		foreach($this->getLevel()->getCollidingEntities($this->getBoundingBox()->expandedCopy(0.25, 0.25, 0.25), $this) as $entity){
			if($entity instanceof Living or $entity instanceof Human){
 			 $this->collide = 3;
 			 $this->setCollider($entity);
 		 	}
 	 	}

		if($this->isKnockBack()){
			$this->mobKnockback($this->damager, 0, $this->x - $this->damager->x, $this->z - $this->damager->z, 0.3);
			return;
		}

		/*if($this->isCollide()){
			$this->knockback($this->collider, 0, $this->x - $this->collider->x, $this->z - $this->collider->z, 1);
			return;
		}*/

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
				if(mt_rand(0, 4) == 1){
					$this->setMoveState(WalkingEntity::MOVE_STATE_LOOK_AT_PLAYER);
				}elseif(mt_rand(0, 32) == 1){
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
					$this->setMoveState(WalkingEntity::MOVE_STATE_STILL);
				}
			break;
		}
	}

	public function doGravity(){
		$block = $this->level->getBlock(new Vector3(Math::floorFloat($this->x), Math::floorFloat($this->y - 1), Math::floorFloat($this->z)));
		if(!($block instanceof Air) && !($block instanceof Liquid)){
			$blockY = Math::floorFloat($this->y);
			if($this->y - $this->gravity * 4 > $blockY){
				if(!$this->isKnockback()){
					$motionY = -$this->gravity * 4;
				}
			}
		}else{
			//$this->motionY -= ($this->gravity * 4) / 2;
			$motionY = -($this->gravity * 4 / 2);
		}
		if($this->getMoveState() != WalkingEntity::MOVE_STATE_WALKING and $this->getMoveState() != WalkingEntity::MOVE_STATE_FOLLOW_TARGET){
			if($motionY != null){
				$this->move(0, $motionY, 0);
				$this->updateMovement();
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
		$randomPos->y = $this->level->getHighestBlockAt($randomPos->getX(), $randomPos->getZ());

		$this->setMovePosition($randomPos);
	}

	public function moveTo($to, $lookAt = false){
	  $finalX = $to->x - $this->x;
	  $finalZ = $to->z - $this->z;
	  if($finalX ** 2 + $finalZ ** 2 <= 1){
	    $this->setMovePosition(null);
			return;
	  }
	  $diff = abs($finalX) + abs($finalZ);
	  $this->motionX = ($this->isSwimming() ? $this->getSpeed() / 2 : $this->getSpeed()) * 0.15 * ($finalX / $diff);
	  $this->motionZ = ($this->isSwimming() ? $this->getSpeed() / 2 : $this->getSpeed()) * 0.15 * ($finalZ / $diff);
		$this->yaw = -atan2($this->motionX, $this->motionZ) * 180 / M_PI;

		$block = $this->level->getBlock(new Vector3(Math::floorFloat($this->x + $this->motionX), Math::floorFloat($this->y - 1), Math::floorFloat($this->z + $this->motionZ)));
		if(!($block instanceof Air) && !($block instanceof Liquid)){
			$blockY = Math::floorFloat($this->y);
			if($this->y - $this->gravity * 4 > $blockY){
				if(!$this->isKnockback()){
					$this->motionY = -$this->gravity * 4;
				}
			}
		}else{
			//$this->motionY -= ($this->gravity * 4) / 2;
			$this->motionY = -($this->gravity * 4 / 2);
		}

		$v = $this->getDirectionVector();
		$block = $this->level->getBlock(new Vector3($this->x + $v->x, $this->y, $this->z + $v->z));
		if($block->isSolid()){
			$block = $this->level->getBlock(new Vector3($this->x + $v->x, $this->y + 1, $this->z + $v->z));
	    $blocks = array(85, 183, 184, 185, 186, 187);
			if(!$block->isSolid() and !in_array($block->getId(), $blocks)){
				$this->motionY = 0.3; //jump
			}else{
				$this->setMovePosition(null);
				return;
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
		$this->updateMovement();
	}

	public function defaultMove(){
		$this->move = false;
		if($this->isKnockBack()){
			$this->move = true;
			$this->mobKnockback($this->damager, 0, $this->x - $this->damager->x, $this->z - $this->damager->z, 0.3);
			return;
		}

		if($this->isCollide()){
			$this->move = true;
			$this->knockback($this->collider, 0, $this->x - $this->collider->x, $this->z - $this->collider->z, 0.2);
			return;
		}

		if ($this->y - $this->gravity * 4 > $blockY) {
			if(!$this->isKnockback()){
				$this->motionY = -$this->gravity * 4;
			}
		}

		if($this->isSwimming()){
			$this->motionY = 0.084;
		}

		if($this->nearby instanceof Vector3){
			$this->move = true;

			$angle = atan2($this->nearby->z - $this->z, $this->nearby->x - $this->x);
			$this->yaw = (($angle * 180) / M_PI) - 90;
			$xx = $this->nearby->x - $this->x;
			$yy = $this->nearby->y - $this->y;
			$zz = $this->nearby->y - $this->y;
			$this->pitch = $yy == 0 ? 0 : rad2deg(-atan2($yy, sqrt($xx ** 2 + $zz ** 2)));
			return;
		}

		if($this->random instanceof Vector3){
			$this->moveRandom($this->random);
			return;
		}

		if($this->target instanceof Vector3){
			$this->moveToTarget($this->target);
			return;
		}

		if($this->move === false){
			$this->motionX = 0;
			$this->motionZ = 0;
			$rand = mt_rand(1, 4);
			if ($rand === 1) {
				$this->setMovePosition(new Vector3($this->x + rand(-8, 8), $this->y, $this->z + rand(-8, 8)));
			}elseif ($rand > 1 and $rand < 5) {
				$this->yaw = max(-180, min(180, ($this->yaw + rand(-90, 90))));
			}elseif ($rand > 5 and $rand < 10) {
				foreach($this->server->getOnlinePlayers() as $player){
					if($this->distance($player) < 5){
						$this->lookAt($this, $player);
					}
				}
			}
			$this->getLevel()->addEntityMovement($this->chunk->getX(), $this->chunk->getZ(), $this->id, $this->x, $this->y, $this->z, $this->yaw, $this->pitch);
			$this->move($this->motionX, $this->motionY, $this->motionZ);
		}
	}

	public function attack($damage, EntityDamageEvent $source){
		parent::attack($damage, $source);
	  if($source instanceof EntityDamageByEntityEvent){
	  	$damager = $source->getDamager();
	    $entity = $source->getEntity();

	    if($source->getEntity() instanceof $this){//извините по другому кнокбек не работает блять(( если ты знаешь как сделать по другому напиши мне в вк пж
	   		$this->damager = $damager;
	  		$this->knockback = 2;
			}

	    if($damager instanceof Player){
				if($damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_FIRE_ASPECT)){
	      	$entity->setOnFire(3);
	      }
	    }
		}
	}
}
