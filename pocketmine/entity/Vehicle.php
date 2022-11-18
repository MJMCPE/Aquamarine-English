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

use pocketmine\event\entity\EntityDeathEvent;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;

class Vehicle extends Entity implements Rideable {

  public function kill(){
    parent::kill();
    foreach($this->getDrops() as $item){
      $this->getLevel()->dropItem($this, $item);
    }
  }

  public function performHurtAnimation(): void{
    $this->setRollingAmplitude(9);
    $this->setRollingDirection($this->rollingDirection ? 1 : -1);
    $this->rollingDirection = !$this->rollingDirection;
  }

  public function getRollingAmplitude(): ?int{
    return $this->getDataProperty(self::DATA_HURT_TIME, self::DATA_TYPE_INT);
  }

  public function setRollingAmplitude(int $time): void{
    $this->setDataProperty(self::DATA_HURT_TIME, self::DATA_TYPE_INT, $time);
  }

  public function getRollingDirection(): int{
    return $this->getDataProperty(self::DATA_HURT_DIRECTION, self::DATA_TYPE_INT);
  }

  public function setRollingDirection(int $direction): void{
    $this->setDataProperty(self::DATA_HURT_DIRECTION, self::DATA_TYPE_INT, $direction);
  }

  public function spawnTo(Player $player){
    $pk = new AddEntityPacket();
    $pk->eid = $this->getId();
    $pk->type = $this::NETWORK_ID;
    $pk->x = $this->x;
    $pk->y = $this->y + $this->getEyeHeight() - 1.2;
    $pk->z = $this->z;
    $pk->speedX = 0;
    $pk->speedY = 0;
    $pk->speedZ = 0;
    $pk->yaw = 0;
    $pk->pitch = 0;
    $pk->metadata = $this->dataProperties;
    $player->dataPacket($pk);

    parent::spawnTo($player);
  }
}
