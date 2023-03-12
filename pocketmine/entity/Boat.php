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

use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\level\Level;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\block\Water;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\network\mcpe\protocol\EntityEventPacket;
use pocketmine\Player;

class Boat extends Vehicle {
	const NETWORK_ID = 90;

	public float $height = 0.7;
	public float $width = 1.6;

	public float $gravity = 0.5;
	public float $drag = 0.1;

	/**
	 * Boat constructor.
	 *
	 * @param Level       $level
	 * @param CompoundTag $nbt
	 */
	public function __construct(Level $level, CompoundTag $nbt){
		if(!isset($nbt->WoodID)){
			$nbt->WoodID = new IntTag("WoodID", 0);
		}
		parent::__construct($level, $nbt);
		$this->setDataProperty(self::DATA_VARIANT, self::DATA_TYPE_INT, $this->getWoodID());
	}

	public function initEntity(){
		$this->setMaxHealth(6);
    $this->setHealth($this->getMaxHealth());
		parent::initEntity();
	}

	/**
	 * @return int
	 */
	public function getWoodID() : int{
		return (int) $this->namedtag["WoodID"];
	}

	/**
	 * @param float             $damage
	 * @param EntityDamageEvent $source
	 *
	 * @return bool|void
	 */
	public function attack(EntityDamageEvent $source): bool{
		parent::attack($source);

		if(!$source->isCancelled()){
			$this->performHurtAnimation();
		}
		return true;
	}

	/**
	 * @param $currentTick
	 *
	 * @return bool
	 */
	public function onUpdate(int $currentTick): bool{
		$hasUpdate = parent::onUpdate($currentTick);
		if($this->closed){
			return false;
		}

		if($this->linkedEntity === null){
			$this->doGravity();
			$this->doKnockback();
		}

		return $hasUpdate;
	}

	public function doKnockback(){
    foreach($this->getLevel()->getCollidingEntities($this->getBoundingBox()->expandedCopy(0.10, 0.10, 0.10), $this) as $entity){
			if($entity instanceof Living or $entity instanceof Human or $entity instanceof Vehicle){
        $this->collisionKnockback($entity, 0.01);
				$this->move($this->motionX, 0, $this->motionZ);
			}
		}
  }

  public function doGravity(){
    $friction = 1 - $this->drag;
		if($this->onGround and (abs($this->motionX) > 0.00001 or abs($this->motionZ) > 0.00001)){
			$friction = $this->getLevel()->getBlock($this->temporalVector->setComponents((int) floor($this->x), (int) floor($this->y - 1), (int) floor($this->z) - 1))->getFrictionFactor() * $friction;
		}

		$this->motionX *= $friction;
		$this->motionZ *= $friction;

		$block = $this->level->getBlock(new Vector3($this->x, $this->y - 0.45, $this->z));
    if($block->getBoundingBox() !== null or $block instanceof Water){
			$this->motionY = 0;
		}else{
			$this->motionY -= 0.05;
		}

    if($this->level->getBlock(new Vector3($this->x, $this->y - 0.35, $this->z))->getBoundingBox() !== null){
			$this->motionY = 0.1;
		}

    $this->move($this->motionX, $this->motionY, $this->motionZ);
	}


	/**
	 * @return array
	 */
	public function getDrops(){
		return [
			ItemItem::get(ItemItem::BOAT, (int) $this->namedtag["WoodID"], 1)
		];
	}
}
