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
use pocketmine\level\particle\InstantEnchantParticle;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\IntTag;

class EnderDragonPotionCloud extends Entity{

	public const int NETWORK_ID = 31415;

	public float $width = 0;
	public float $height = 0;

	private float $radius = 4;
	private int $duration = 600;
	private int $lastDamage = 0;

	public function initEntity(): void{
		parent::initEntity();

		if(!isset($this->namedtag->Radius)){
			$this->namedtag->Radius = new FloatTag("Radius", $this->radius);
		}
		$this->radius = (float) $this->namedtag["Radius"];

		if(!isset($this->namedtag->Duration)){
			$this->namedtag->Duration = new IntTag("Duration", $this->duration);
		}
		$this->duration = (int) $this->namedtag["Duration"];
	}

	public function setDuration(int $duration): void{
		$this->namedtag->Duration = new IntTag("Duration", $duration);
		$this->duration = $duration;
	}

	public function setradius(float $radius): void{
		$this->namedtag->Radius = new FloatTag("Radius", $radius);
		$this->radius = $radius;
	}

	public function onUpdate(int $currentTick): bool{
		if($this->closed){
			return false;
		}

		if($this->age > $this->duration or $this->radius <= 0){
			$this->close();
			return false;
		}

		$this->timings->startTiming();

		$this->age++;

		for($i = 0; $i < 50; $i++){
			$angle = deg2rad(mt_rand(0, 360));
			$distance = mt_rand(0, (int) round($this->radius * 10000)) / 10000;
			
			$offsetX = $distance * cos($angle);
			$offsetZ = $distance * sin($angle);
			
			$this->getLevel()->addParticle(new InstantEnchantParticle(new Vector3($this->x + $offsetX, $this->y, $this->z + $offsetZ), 166, 0, 255));
		}

		if($this->lastDamage > 0){
			$this->lastDamage--;
		}else{
			$bb = new AxisAlignedBB($this->x - $this->radius, $this->y - 0.5, $this->z - $this->radius, $this->x + $this->radius, $this->y + 1, $this->z + $this->radius);
			foreach($this->getLevel()->getCollidingEntities($bb, $this) as $collidingEntity){
				if($collidingEntity instanceof Living && $collidingEntity->distance($this) <= $this->radius){
					$collidingEntity->addEffect(Effect::getEffect(Effect::HARMING)->setDuration(1)->setAmplifier(1));
				}
			}
			$this->lastDamage = 5;
		}

		$this->timings->stopTiming();

		return true;
	}

	public function getName(): string{
		return "Ender Dragon Potion Cloud";
	}

	public function canCollideWith(Entity $entity): bool{
		return $entity instanceof Living;
	}
}
