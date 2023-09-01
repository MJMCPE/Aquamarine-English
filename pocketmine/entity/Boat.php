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

	public float $height = 0.5;
	public float $width = 1.4;

	protected float $baseOffset = 0.365;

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

	public function getWoodID(): int{
		return (int) $this->namedtag["WoodID"];
	}

	public function attack(EntityDamageEvent $source): bool{
		parent::attack($source);

		if(!$source->isCancelled()){
			$this->performHurtAnimation();
		}
		return true;
	}

	public function onUpdate(int $currentTick): bool{
		$hasUpdate = parent::onUpdate($currentTick);
		if($this->closed){
			return false;
		}

		if($this->linkedEntity === null and $this->isAlive()){
			$this->doKnockback();
		}

		$block = $this->level->getBlock(new Vector3($this->x, $this->y - 0.43, $this->z));
    if($block->getBoundingBox() !== null or $block instanceof Water){
			$this->motionY = 0.08;
		}

		return $hasUpdate;
	}

	public function doKnockback(): void{
    foreach($this->getLevel()->getCollidingEntities($this->getBoundingBox()->expandedCopy(-0.08, -0.08, -0.08), $this) as $entity){
			if($entity instanceof Living or $entity instanceof Human or $entity instanceof Vehicle){
        $this->getLevel()->getServer()->addAsyncCollision([
    			"eid" => $this->getId(),
    			"levelId" => $this->getLevel()->getId(),
    			"bb" => $this->boundingBox,
          "power" => 0.02,
    		]);
        //$this->collisionKnockback($entity, 0.13);
			}
		}
  }


	public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::BOAT, (int) $this->namedtag["WoodID"], 1)
		];
	}
}
