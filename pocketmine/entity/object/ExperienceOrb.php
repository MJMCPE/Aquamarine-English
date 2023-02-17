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

use pocketmine\entity\Entity;
use pocketmine\entity\Human;
use pocketmine\nbt\tag\ShortTag;use pocketmine\nbt\tag\IntTag;use pocketmine\Player;
use pocketmine\network\mcpe\protocol\AddEntityPacket;

class ExperienceOrb extends Entity {
	const NETWORK_ID = self::XP_ORB;
  /**
   * Max distance an orb will follow a player across.
   */
  const MAX_TARGET_DISTANCE = 8.0;

  /**
   * Split sizes used for dropping experience orbs.
   */
  const ORB_SPLIT_SIZES = [2477, 1237, 617, 307, 149, 73, 37, 17, 7, 3, 1]; //This is indexed biggest to smallest so that we can return as soon as we found the biggest value.

  /**
   * Returns the largest size of normal XP orb that will be spawned for the specified amount of XP. Used to split XP
   * up into multiple orbs when an amount of XP is dropped.
   *
   * @param int $amount
   *
   * @return int
   */
  public static function getMaxOrbSize(int $amount) : int{
    foreach(self::ORB_SPLIT_SIZES as $split){
      if($amount >= $split){
        return $split;
      }
    }

    return 1;
  }

  /**
   * Splits the specified amount of XP into an array of acceptable XP orb sizes.
   *
   * @param int $amount
   *
   * @return int[]
   */
  public static function splitIntoOrbSizes(int $amount) : array{
    $result = [];

    while($amount > 0){
      $size = self::getMaxOrbSize($amount);
      $result[] = $size;
      $amount -= $size;
    }

    return $result;
  }

  public float $height = 0.25;
  public float $width = 0.25;

  public float $gravity = 0.04;
  public float $drag = 0.02;

  /**
   * @var int
   * Ticker used for determining interval in which to look for new target players.
   */
  protected int $lookForTargetTime = 0;

  /**
   * @var int|null
   * Runtime entity ID of the player this XP orb is targeting.
   */
  protected ?int $targetPlayerRuntimeId = null;

  protected function initEntity(){
    parent::initEntity();

		if(!isset($this->namedtag->Age)){
			$this->namedtag->Age = new IntTag("Age", 0);
		}
		$this->age = (int) $this->namedtag["Age"];

    if(!isset($this->namedtag->Experience)){
			$this->close();
    }
		$value = (int) $this->namedtag["Experience"];
		if($value <= 0){
			$this->close();
		}

    $this->setXpValue($value);
  }

  public function saveNBT(){
    parent::saveNBT();

    $this->namedtag->Age = new IntTag("Age", $this->age);
    $this->namedtag->Experience = new IntTag("Experience", $this->getXpValue());
  }

  public function getXpValue() : int{
		return $this->getDataProperty(Entity::DATA_EXPERIENCE_VALUE) ?? 0;
  }

  public function setXpValue(int $amount){
    if($amount <= 0){
      throw new \InvalidArgumentException("XP amount must be greater than 0, got $amount");
    }
		$this->setDataProperty(Entity::DATA_EXPERIENCE_VALUE, Entity::DATA_TYPE_INT, $amount);
  }

  public function hasTargetPlayer() : bool{
    return $this->targetPlayerRuntimeId !== null;
  }

  public function getTargetPlayer(){
    if($this->targetPlayerRuntimeId === null){
      return null;
    }

    $entity = $this->server->findEntity($this->targetPlayerRuntimeId, $this->level);
    if($entity instanceof Human){
      return $entity;
    }

    return null;
  }

  public function setTargetPlayer($player){
    $this->targetPlayerRuntimeId = $player ? $player->getId() : null;
  }

  //public function entityBaseTick(int $tickDiff = 1) : bool{
	public function entityBaseTick($tickDiff = 1, $EnchantL = 0){
    $hasUpdate = parent::entityBaseTick($tickDiff);

    if($this->age > 6000){
      $this->close();
      return false;
    }

    $currentTarget = $this->getTargetPlayer();

    if($this->lookForTargetTime >= 20){
      if($currentTarget === null or $currentTarget->distanceSquared($this) > self::MAX_TARGET_DISTANCE ** 2){
        $this->setTargetPlayer(null);

        $newTarget = $this->level->getNearestEntity($this, self::MAX_TARGET_DISTANCE, Human::class);

        if($newTarget instanceof Human and !($newTarget instanceof Player and $newTarget->isSpectator())){
          $currentTarget = $newTarget;
          $this->setTargetPlayer($currentTarget);
        }
      }

      $this->lookForTargetTime = 0;
    }else{
      $this->lookForTargetTime += $tickDiff;
    }

    if($currentTarget !== null){
      $vector = $currentTarget->subtract($this)->add(0, $currentTarget->getEyeHeight() / 2, 0)->divide(self::MAX_TARGET_DISTANCE);

      $distance = $vector->length();
      $oneMinusDistance = (1 - $distance) ** 2;

      if($oneMinusDistance > 0){
        $this->motionX += $vector->x / $distance * $oneMinusDistance * 0.2;
        $this->motionY += $vector->y / $distance * $oneMinusDistance * 0.2;
        $this->motionZ += $vector->z / $distance * $oneMinusDistance * 0.2;
      }

      if($currentTarget->canPickupXp() and $this->boundingBox->intersectsWith($currentTarget->getBoundingBox())){
        $currentTarget->addXp($this->getXpValue());
        $currentTarget->resetXpCooldown();
				$this->close();

        //TODO: check Mending enchantment
      }
    }

    return $hasUpdate;
  }

	public function spawnTo(Player $player){
		//$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_NO_AI, true);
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

		parent::spawnTo($player);
	}
}
