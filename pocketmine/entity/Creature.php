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

namespace pocketmine\entity;

use pocketmine\Player;
use pocketmine\block\Water;
use pocketmine\event\Timings;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\{FloatTag, DoubleTag, ListTag, CompoundTag, ByteTag};
use pocketmine\entity\behavior\Behavior;
use pocketmine\network\mcpe\protocol\AddEntityPacket;

abstract class Creature extends Living {

	protected int $knockbackTicks = 0;
	protected array $behaviors = [];
	public ?Behavior $currentBehavior = null;
	protected bool $behaviorEnabled = false;

	public function initEntity(){
		parent::initEntity();

		$this->setMoving($this->getLevel()->getServer()->enableMobsBehavior);

		if(isset($this->namedtag->Mooving)){
			$this->namedtag->Moving = new ByteTag("Moving", (int) $this->namedtag["Mooving"]);
			unset($this->namedtag->Mooving);
		}
		if(isset($this->namedtag->Moving)){
			$this->setMoving($this->namedtag["Moving"]);
		}
	}

	public function setMoving(bool $moving = true){
		$this->behaviorEnabled = $moving;
	}

	public function isMoving(): bool{
		return $this->behaviorEnabled;
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->Moving = new ByteTag("Moving", $this->isMoving() ? 1 : 0);
	}

	public function onAttack(EntityDamageEvent $source){}
	public function shoot(Entity $entity){}

	public function canBeBaby(): bool{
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

	public function isShooting(): bool{
		return false;
	}

	public function knockBack(float $x, float $z, float $force = self::DEFAULT_KNOCKBACK_FORCE, ?float $verticalLimit = self::DEFAULT_KNOCKBACK_VERTICAL_LIMIT): void{
		parent::knockBack($x, $z, $force, $verticalLimit);
		$this->knockbackTicks = 10;
	}

	public function insideOfWater() : bool{
    if($this->height > 1 || $this->isBaby()) return $this->level->getBlockAt((int) floor($this->x), (int) floor($this->y + 0.85), (int) floor($this->z)) instanceof Water;
		$block = $this->level->getBlockAt((int) floor($this->x), (int) floor($this->y + 0.7), (int) floor($this->z));

		return $block instanceof Water;
	}

	public function onUpdate(int $currentTick): bool{
		if($this->closed) return false;
		if($this->isAlive()){
			Timings::$timerEntityAI->startTiming();
			$tickDiff = $currentTick - $this->lastUpdate;

			if($this->isInsideOfWater()){
		   	$this->swimmingTicks = 20;
			}

			if($this->knockbackTicks > 0){
				$this->knockbackTicks -= $tickDiff;
			}else{
				if($this->behaviorEnabled){
					$this->currentBehavior = $this->checkBehavior($tickDiff);
					if($this->currentBehavior !== null){
						$this->currentBehavior->onTick();
					}
					Timings::$timerEntityAICollision->startTiming();
					$this->checkCollision();
					Timings::$timerEntityAICollision->stopTiming();
				}
			}
			Timings::$timerEntityAI->stopTiming();
		}

		return parent::onUpdate($currentTick) or $this->currentBehavior !== null;
	}

	public function checkCollision(){
		$this->getLevel()->getServer()->addAsyncCollision([
			"eid" => $this->getId(),
			"levelId" => $this->getLevel()->getId(),
			"bb" => $this->boundingBox,
			"power" => 0.15,
		]);
		/*foreach($this->getLevel()->getCollidingEntities($this->getBoundingBox(), $this) as $entity){
			if($entity instanceof Living){
				$this->collisionKnockback($entity, 0.2);
			}
		}*/

		/*foreach($this->getLevel()->getChunkEntities($this->getFloorX() >> 4, $this->getFloorZ() >> 4) as $ent){
			if($ent->canBeCollidedWith() and $ent !== $this and $this->canCollideWith($ent) and $ent->boundingBox->intersectsWith($this->boundingBox)){
				$this->collisionKnockback($ent, 0.2);
				break;
			}
		}*/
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

			if($behavior->shouldStart()){
				if($this->currentBehavior !== null){
					$this->currentBehavior->onEnd();
				}
				$behavior->onStart();
				return $behavior;
			}
		}
		return null;
	}

	public function getCurrentBehavior(): ?Behavior{
		return $this->currentBehavior;
	}

	public function setCurrentBehavior(?Behavior $behavior){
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

	public function isbehaviorEnabled() : bool{
		return $this->behaviorEnabled;
	}

	public function setbehaviorEnabled(bool $value = true){
		$this->behaviorEnabled = $value;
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

	public function nbtShoot(){
		return new CompoundTag("", [
			"Pos" => new ListTag("Pos", [
				new DoubleTag("", $this->x + (-sin($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI) * 0.5)),
        new DoubleTag("", $this->y + 1.62),
        new DoubleTag("", $this->z +(cos($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI) * 0.5))
      ]),
      "Motion" => new ListTag("Motion", [
        new DoubleTag("", -sin($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI) * 1.2),
        new DoubleTag("", -sin($this->pitch / 180 * M_PI) * 1.2),
        new DoubleTag("", cos($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI) * 1.2)
      ]),
      "Rotation" => new ListTag("Rotation", [
        new FloatTag("", $this->yaw),
        new FloatTag("", $this->pitch)
      ]),
    ]);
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
