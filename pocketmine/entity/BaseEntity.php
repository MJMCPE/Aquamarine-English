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

use pocketmine\entity\{Entity, Attribute, Creature};
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\nbt\tag\{CompoundTag, ListTag, DoubleTag, FloatTag, ByteTag};
use pocketmine\block\Water;
use pocketmine\level\Location;
use pocketmine\level\Position;

abstract class BaseEntity extends Creature{
  /*default knockback not stable*/

	public $canBeBaby = false;

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);

		if($this->canBeBaby){
			if(!isset($nbt->isBaby)){
				$nbt->isBaby = new ByteTag("isBaby", 0);
			}

			if($this->isBaby()){
				$this->setBaby();
			}
		}
	}

	public function isBaby(){
		return (int) $this->namedtag["isBaby"] > 0;
	}

	public function setBaby(bool $value = true){
		$this->namedtag->isBaby = new ByteTag("isBaby", $value ? 1 : 0);
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_BABY, true);
		$this->setScale(0.5);
	}

	public static function create($type, Position $source, ...$args){
		$nbt = new CompoundTag("", [
			"Pos" => new ListTag("Pos", [
				new DoubleTag("", $source->x),
				new DoubleTag("", $source->y),
				new DoubleTag("", $source->z)
			]),
			"Motion" => new ListTag("Motion", [
				new DoubleTag("", 0),
				new DoubleTag("", 0),
				new DoubleTag("", 0)
			]),
			"Rotation" => new ListTag("Rotation", [
				new FloatTag("", $source instanceof Location ? $source->yaw : 0),
				new FloatTag("", $source instanceof Location ? $source->pitch : 0)
			]),
		]);
		return Entity::createEntity($type, $source->getLevel(), $nbt, ...$args);
	}

	public function spawnTo(Player $player){
		if(
			!isset($this->hasSpawned[$player->getId()])
			&& isset($player->usedChunks[Level::chunkHash($this->chunk->getX(), $this->chunk->getZ())])
		){
			$pk = new AddEntityPacket();
			$pk->eid = $this->getID();
			$pk->type = static::NETWORK_ID;
			$pk->x = $this->x;
			$pk->y = $this->y;
			$pk->z = $this->z;
			$pk->speedX = 0;
			$pk->speedY = 0;
			$pk->speedZ = 0;
			$pk->yaw = $this->yaw;
			$pk->pitch = $this->pitch;
			$pk->metadata = $this->dataProperties;
			$player->dataPacket($pk);

			$this->hasSpawned[$player->getId()] = $player;
		}
	}

	public function mobKnockBack(Entity $attacker, $damage, $x, $z, $base = 0.4){
		$f = sqrt($x * $x + $z * $z);
		if($f <= 0){
			return;
		}
		if(mt_rand() / mt_getrandmax() > $this->getAttributeMap()->getAttribute(Attribute::KNOCKBACK_RESISTANCE)->getValue()){
			$f = 1 / $f;

			$motion = new Vector3($this->motionX, $this->motionY, $this->motionZ);

			$motion->x += $x * $f * $base * 2;
			$motion->y = $base / 2.5;
			$motion->z += $z * $f * $base * 2;

			if($motion->y > $base){
				$motion->y = $base / 2.5;
			}

			$this->setMotion($motion);
		}
	}

 /* default insideofwater is not compatible */
	public function insideOfWater() : bool{
    if($this->height > 1 || $this->isBaby()) return $this->level->getBlockAt((int) floor($this->x), (int) floor($this->y + 0.85), (int) floor($this->z)) instanceof Water;
		$block = $this->level->getBlockAt((int) floor($this->x), (int) floor($this->y + 0.7), (int) floor($this->z));

		return $block instanceof Water;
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
}
