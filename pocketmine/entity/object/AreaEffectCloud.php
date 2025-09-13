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

declare(strict_types=1);

namespace pocketmine\entity\object;

use pocketmine\entity\Effect;
use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\item\Potion;
use pocketmine\level\particle\Particle;
use pocketmine\math\AxisAlignedBB;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;

class AreaEffectCloud extends Entity {
	public const int NETWORK_ID = self::AREA_EFFECT_CLOUD;

	public float $width = 5;
	public float $height = 1;

	private int $PotionId = Potion::HEALING;
	private float $Radius = 3;
	private float $RadiusOnUse = -0.5;
	private float $RadiusPerTick = -0.005;
	private int $WaitTime = 10;
	private int $Duration = 600;
	private int $DurationOnUse = 0;

	public function initEntity(): void{
		parent::initEntity();

		if(!isset($this->namedtag->PotionId)){
			$this->namedtag->PotionId = new ShortTag("PotionId", $this->PotionId);
		}
		$this->PotionId = (int) $this->namedtag["PotionId"];

		if(!isset($this->namedtag->Radius)){
			$this->namedtag->Radius = new FloatTag("Radius", $this->Radius);
		}
		$this->Radius = (float) $this->namedtag["Radius"];

		if(!isset($this->namedtag->RadiusOnUse)){
			$this->namedtag->RadiusOnUse = new FloatTag("RadiusOnUse", $this->RadiusOnUse);
		}
		$this->RadiusOnUse = (float) $this->namedtag["RadiusOnUse"];

		if(!isset($this->namedtag->RadiusPerTick)){
			$this->namedtag->RadiusPerTick = new FloatTag("RadiusPerTick", $this->RadiusPerTick);
		}
		$this->RadiusPerTick = (float) $this->namedtag["RadiusPerTick"];

		if(!isset($this->namedtag->WaitTime)){
			$this->namedtag->WaitTime = new IntTag("WaitTime", $this->WaitTime);
		}
		$this->WaitTime = (int) $this->namedtag["WaitTime"];

		if(!isset($this->namedtag->Duration)){
			$this->namedtag->Duration = new IntTag("Duration", $this->Duration);
		}
		$this->Duration = $this->namedtag["Duration"];

		if(!isset($this->namedtag->DurationOnUse)){
			$this->namedtag->DurationOnUse = new IntTag("DurationOnUse", $this->DurationOnUse);
		}
		$this->DurationOnUse = $this->namedtag["DurationOnUse"];

		$this->setDataProperty(Entity::DATA_AREA_EFFECT_CLOUD_PARTICLE_ID, Entity::DATA_TYPE_INT, $this->PotionId);
		$this->setDataProperty(Entity::DATA_AREA_EFFECT_CLOUD_RADIUS, Entity::DATA_TYPE_FLOAT, $this->Radius);
		$this->setDataProperty(Entity::DATA_AREA_EFFECT_CLOUD_WAITING, Entity::DATA_TYPE_INT, $this->WaitTime);
		$this->setDataProperty(Entity::DATA_BOUNDING_BOX_HEIGHT, Entity::DATA_TYPE_FLOAT, $this->height);
		$this->setDataProperty(Entity::DATA_BOUNDING_BOX_WIDTH, Entity::DATA_TYPE_FLOAT, $this->Radius * 2);
		$this->setDataProperty(Entity::DATA_POTION_AMBIENT, Entity::DATA_TYPE_BYTE, 1);
	}

	public function setDuration(int $duration): void{
		$this->namedtag->Duration = new IntTag("Duration", $duration);
		$this->Duration = $duration;
	}

	public function setPotionId(int $potionId): void{
		$this->namedtag->PotionId = new ShortTag("PotionId", $potionId);
		$this->PotionId = $potionId;
	}

	public function setRadius(float $radius): void{
		$this->namedtag->Radius = new FloatTag("Radius", $radius);
		$this->Radius = $radius;
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
		if($this->closed){
			return false;
		}

		$this->timings->startTiming();

		$hasUpdate = parent::entityBaseTick($tickDiff);

		if($this->age > $this->Duration || $this->PotionId == 0 || $this->Radius <= 0){
			$this->close();
			$hasUpdate = true;
		}else{
			$effects = Potion::getEffectsById($this->PotionId);
			if(count($effects) <= 0){
				$this->close();
				$this->timings->stopTiming();

				return true;
			}
			/** @var Effect[] $effects */
			$firsteffect = $effects[0]; //Todo multiple effects
			$this->setDataProperty(Entity::DATA_POTION_COLOR, Entity::DATA_TYPE_INT, $firsteffect->getColorARGB());
			$this->Radius += $this->RadiusPerTick;
			$this->setDataProperty(Entity::DATA_BOUNDING_BOX_WIDTH, Entity::DATA_TYPE_FLOAT, $this->Radius * 2);
			if($this->WaitTime > 0){
				$this->WaitTime--;
				$this->timings->stopTiming();

				return true;
			}
			$bb = new AxisAlignedBB($this->x - $this->Radius, $this->y, $this->z - $this->Radius, $this->x + $this->Radius, $this->y + $this->height, $this->z + $this->Radius);
			$used = false;
			foreach($this->getLevel()->getCollidingEntities($bb, $this) as $collidingEntity){
				if($collidingEntity instanceof Living && $collidingEntity->distanceSquared($this) <= $this->Radius ** 2){
					$used = true;
					foreach($effects as $eff){
						$collidingEntity->addEffect($eff);
					}
				}
			}
			if($used){
				$this->Duration -= $this->DurationOnUse;
				$this->Radius += $this->RadiusOnUse;
				$this->WaitTime = 10;
			}
		}

		$this->setDataProperty(Entity::DATA_AREA_EFFECT_CLOUD_RADIUS, Entity::DATA_TYPE_FLOAT, $this->Radius);
		$this->setDataProperty(Entity::DATA_AREA_EFFECT_CLOUD_WAITING, Entity::DATA_TYPE_INT, $this->WaitTime);

		$this->timings->stopTiming();

		return $hasUpdate;
	}

	public function getName(): string{
		return "Area Effect Cloud";
	}

	public function spawnTo(Player $player): void{
		parent::spawnTo($player);
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = self::NETWORK_ID;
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
	}

	public function canCollideWith(Entity $entity) : bool{
		return $entity instanceof Living;
	}
}
