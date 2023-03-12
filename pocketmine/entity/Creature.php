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

use pocketmine\Player;
use pocketmine\block\Water;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\entity\behavior\Behavior;
use pocketmine\utils\Random;
use pocketmine\network\mcpe\protocol\AddEntityPacket;

abstract class Creature extends Living {

	protected int $knockbackTicks = 0;
	protected array $behaviors = [];
	protected ?Behavior $currentBehavior = null;
	public Random $random;
	protected bool $behaviorsEnabled = false;
	protected int $behaviorCheckTime = 15;

	public function initEntity(){
		parent::initEntity();

		$this->random = new Random();
		$this->behaviorsEnabled = true;//(bool) $this->level->getServer()->getAdvancedProperty("mob-ai.enable", false);
	}

	public function onAttack(EntityDamageEvent $source): bool{
		return false;
	}

	public function getHorizDir(){
			$vec = new Vector3;

			$pitch = 0;
			$yaw = $this->yaw;
			$vec->x = -sin($yaw) * cos($pitch);
			$vec->y = -sin($pitch);
			$vec->z = sin($yaw) * cos($pitch);

			return $vec->normalize();
	}

	public function getMaxArgDistance(): int{
		return 0;
	}

	public function getDamage(): int{
		return 0;
	}

	public function getMaxAttackDistance(): float{
    return 0;
  }

	public function isShooting(): bool{
		return false;
	}

	public function knockBack(Entity $attacker, $damage, $x, $z, $base = 0.2){
		parent::knockBack($attacker, $damage, $x, $z, $base);
		$this->knockbackTicks = 10;
	}

	public function insideOfWater() : bool{
    if($this->height > 1 || $this->isBaby()) return $this->level->getBlockAt((int) floor($this->x), (int) floor($this->y + 0.85), (int) floor($this->z)) instanceof Water;
		$block = $this->level->getBlockAt((int) floor($this->x), (int) floor($this->y + 0.7), (int) floor($this->z));

		return $block instanceof Water;
	}

	public function onUpdate(int $currentTick): bool{
		if($this->closed) return false;

		$tickDiff = $currentTick - $this->lastUpdate;

		if($this->isInsideOfWater()){
	   	$this->swimmingTicks = 20;
		}

		if($this->knockbackTicks > 0){
			$this->knockbackTicks -= $tickDiff;
		}else{
			if($this->behaviorsEnabled){
				$this->currentBehavior = $this->checkBehavior($tickDiff);
				if($this->currentBehavior != null){
					$this->currentBehavior->onTick();
				}
			}
		}

		return parent::onUpdate($currentTick);
	}

	private function checkBehavior(int $tickDiff){
		foreach($this->behaviors as $index => $behavior){
			if($behavior == $this->currentBehavior){
				if($behavior->canContinue()){
					return $behavior;
				}

				$behavior->onEnd();
				$this->currentBehavior = null;
			}

			if($this->behaviorCheckTime <= 0){
				$this->behaviorCheckTime = 10;
				if($behavior->shouldStart()){
					if($this->currentBehavior == null or (array_search($this->currentBehavior, $this->behaviors)) > $index){
						if($this->currentBehavior != null){
							$this->currentBehavior->onEnd();
						}
						return $behavior;
					}
				}
			}else{
				$this->behaviorCheckTime -= $tickDiff;
			}
		}
		return null;
	}

	public function getCurrentBehavior(): Behavior{
		return $this->currentBehavior;
	}

	public function setCurrentBehavior(Behavior $behavior){
		$this->currentBehavior = $behavior;
	}

	public function addBehavior(Behavior $behavior){
		$this->behaviors[] = $behavior;
	}

	public function setBehavior(int $index, Behavior $b){
		$this->behaviors[$index] = $b;
	}

	public function removeBehavior(int $key){
		unset($this->behaviors[$key]);
	}

	public function isBehaviorsEnabled() : bool{
		return $this->behaviorsEnabled;
	}

	public function setBehaviorsEnabled(bool $value = true){
		$this->behaviorsEnabled = $value;
	}

	public function spawnTo(Player $player){
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = static::NETWORK_ID;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = $this->motionX;
		$pk->speedY = $this->motionY;
		$pk->speedZ = $this->motionZ;
		$pk->yaw = $this->yaw;
		$pk->pitch = $this->pitch;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		parent::spawnTo($player);
	}
	/**
	 * @param $mx
	 * @param $mz
	 *
	 * @return float|int
	 * 获取yaw角度
	 */
	public function getMyYaw($mx, $mz){  //根据motion计算转向角度
		//转向计算
		if($mz == 0){  //斜率不存在
			if($mx < 0){
				$yaw = -90;
			}else{
				$yaw = 90;
			}
		}elseif($mx >= 0 and $mz > 0){  //第一象限
            $atan = atan($mx / $mz);
            $yaw = rad2deg($atan);
        }elseif($mx >= 0 and $mz < 0){  //第二象限
            $atan = atan($mx / abs($mz));
            $yaw = 180 - rad2deg($atan);
        }elseif($mx < 0 and $mz < 0){  //第三象限
            $atan = atan($mx / $mz);
            $yaw = -(180 - rad2deg($atan));
        }elseif($mx < 0 and $mz > 0){  //第四象限
            $atan = atan(abs($mx) / $mz);
            $yaw = -(rad2deg($atan));
        }else{
            $yaw = 0;
        }

		$yaw = -$yaw;
		return $yaw;
	}

	/**
	 * @param Vector3 $from
	 * @param Vector3 $to
	 *
	 * @return float|int
	 * 获取pitch角度
	 */
	public function getMyPitch(Vector3 $from, Vector3 $to){
		$distance = $from->distance($to);
		$height = $to->y - $from->y;
		if($height > 0){
			return -rad2deg(asin($height / $distance));
		}elseif($height < 0){
			return rad2deg(asin(-$height / $distance));
		}else{
			return 0;
		}
	}
}
