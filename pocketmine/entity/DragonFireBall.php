<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
*/

namespace pocketmine\entity;

use pocketmine\entity\object\AreaEffectCloud;
use pocketmine\event\entity\ProjectileHitEvent;
use pocketmine\item\Potion;
use pocketmine\level\particle\CriticalParticle;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;
use pocketmine\entity\Projectile;
use pocketmine\entity\Entity;
use pocketmine\level\Explosion;
use pocketmine\event\entity\ExplosionPrimeEvent;
use pocketmine\level\Level;

class DragonFireBall extends Projectile{
	public const int NETWORK_ID = self::DRAGON_FIREBALL;

	public float $width = 0.5;
	public float $height = 0.5;

	protected float $drag = 0.0;
	protected float $gravity = 0.0;

	protected bool $canExplode = true;

	public function __construct(Level $level, CompoundTag $nbt, Entity $shootingEntity = null){
		parent::__construct($level, $nbt, $shootingEntity);
	}

	public function isExplode(){
		return $this->canExplode;
	}

	public function setExplode(bool $bool){
		$this->canExplode = $bool;
	}

	public function onHit(ProjectileHitEvent $event) : void{
		$cloud = Entity::createEntity("EnderDragonPotionCloud", $this->level, Entity::createBaseNBT($this, new Vector3(0, 0 ,0), 0, 0));
		$cloud->spawnToAll();
		$this->close();
	}

	public function onCollideWithEntity(Entity $entity): void{
		$cloud = Entity::createEntity("EnderDragonPotionCloud", $this->level, Entity::createBaseNBT($this, new Vector3(0, 0 ,0), 0, 0));
		$cloud->spawnToAll();
		$this->close();
	}

	public function onUpdate(int $currentTick): bool{
		if($this->age > 1200 or $this->onGround or $this->hadCollision){
			$this->close();
		}

		return parent::onUpdate($currentTick);
	}

	public function spawnTo(Player $player): void{
		parent::spawnTo($player);
		$pk = new AddEntityPacket();
		$pk->type = self::NETWORK_ID;
		$pk->eid = $this->getId();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = $this->motionX;
		$pk->speedY = $this->motionY;
		$pk->speedZ = $this->motionZ;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);
	}
}
