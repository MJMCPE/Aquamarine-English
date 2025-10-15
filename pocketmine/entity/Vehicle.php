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
 * @author - MaruselPlay, LoRd
 * @link https://vk.ru/maruselplay
 * @link https://vk.ru/MisterLoRdIk
 * @link https://github.com/MaruselPlay
 * @link https://github.com/MisterLoRd054
 *
 */

declare(strict_types=1);

namespace pocketmine\entity;

use pocketmine\event\entity\EntityRideEvent;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\network\mcpe\protocol\SetEntityLinkPacket;
use pocketmine\Player;
use pocketmine\item\Item as ItemItem;

abstract class Vehicle extends Entity implements Rideable{

	protected int $hurtTime = 0;
	protected int $hurtDirection = 1;
	protected bool $rollingDirection = false;

	protected function initEntity(): void{
    parent::initEntity();
		$this->setVehicleHealth($this->getMaxHealth());
		$this->setRollingAmplitude($this->getRollingAmplitude());
		$this->setRollingDirection($this->getRollingDirection());
  }

	public function getRollingAmplitude(): int{
		return $this->hurtTime;
	}

	public function setRollingAmplitude(int $time): void{
		$this->hurtTime = $time;
		$this->setDataProperty(self::DATA_HURT_TIME, self::DATA_TYPE_INT, $time);
	}

	public function getRollingDirection(): int{
		return $this->hurtDirection;
	}

	public function setRollingDirection(int $direction): void{
		$this->hurtDirection = $direction;
		$this->setDataProperty(self::DATA_HURT_DIRECTION, self::DATA_TYPE_INT, $direction);
	}

  public function setVehicleHealth(float $health): void{
    $this->setHealth($health);
    $this->setDataProperty(self::DATA_HEALTH, self::DATA_TYPE_INT, (int) $health);
  }

	public function performHurtAnimation(): void{
		$this->setRollingAmplitude(9);
		$this->setRollingDirection($this->rollingDirection ? 1 : -1);
		$this->rollingDirection = !$this->rollingDirection;
		$this->scheduleUpdate();
	}

	public function canRide(): bool{
		return $this->isAlive() and $this->linkedEntity === null;
	}

	public function onInteract(Player $player, ItemItem $item): void{
		if($this->canRide()){
			$player->getServer()->getPluginManager()->callEvent($event = new EntityRideEvent($this, $player));
			if(!$event->isCancelled()){
				$this->mount($player);
			}
		}
	}

	public function mount(Entity $rider): void{
		$rider->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_RIDING, true);
		$rider->setDataProperty(self::DATA_RIDER_SEAT_POSITION, self::DATA_TYPE_VECTOR3F, [0, 1.02, 0]);

		$pk = SetEntityLinkPacket::create($this->getId(), $rider->getId(), SetEntityLinkPacket::TYPE_RIDE);
		$this->broadcastPacketToViewers($pk);
		$this->linkedEntity = $rider;
		$rider->linkedEntity = $this;
	}

	public function dismount(Entity $rider): void{
		$rider->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_RIDING, false);

		$pk = SetEntityLinkPacket::create($this->getId(), $rider->getId(), SetEntityLinkPacket::TYPE_REMOVE);
		$this->broadcastPacketToViewers($pk);
		$this->linkedEntity = null;
		$rider->linkedEntity = null;
	}

	public function shouldUpdateNextTick(int $currentTick): bool{
		if($this->getRollingAmplitude() > 0){
			return true;
		}
		return parent::shouldUpdateNextTick($currentTick);
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
    $hasUpdate = parent::entityBaseTick($tickDiff);
		
		if(!$this->isClosed()){
			if($this->getRollingAmplitude() > 0){
				$this->setRollingAmplitude($this->getRollingAmplitude() - 1);
				$hasUpdate = true;
			}
		}

		return $hasUpdate;
  }

	public function spawnTo(Player $player): void{
		parent::spawnTo($player);
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = $this::NETWORK_ID;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = 0;
		$pk->speedY = 0;
		$pk->speedZ = 0;
		$pk->yaw = 0;
		$pk->pitch = 0;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);
	}
}
