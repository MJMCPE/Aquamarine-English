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

use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\{CompoundTag};
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;

class MinecartTNT extends Minecart {
	const NETWORK_ID = 97;

	public $height = 0.7;
    public $width = 0.98;

    public $drag = 0.2;
	public $gravity = 0.3;

	private $step = 0.3;
	private $owner = null;

    public function initEntity(){
        $this->setMaxHealth(6);
        $this->setHealth($this->getMaxHealth());
        parent::initEntity();
    }

	/**
	 * @return string
	 */
	public function getName() : string{
		return "Minecart TNT";
	}

	/**
	 * @param Player $player
	 */
	public function spawnTo(Player $player){
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = MinecartTNT::NETWORK_ID;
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

		Entity::spawnTo($player);
	}

	public function setOwner(Player $owner){
		$this->owner = $owner;
	}

	public function getOwner(){
		return $this->owner;
	}

	public function getPrimedNBT() : CompoundTag{
	    return Entity::createBaseNBT(
		    new Vector3(
                floor($this->x) + 0.5,
                floor($this->y) + 2,
                floor($this->z) + 0.5
            ), new Vector3(0, 0, 0), 0, 0
        );
	}

	public function getDrops(){
		$cause = $this->lastDamageCause;
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$tnt = new PrimedTNT($this->getLevel(), $this->getPrimedNBT());
				$tnt->spawnToAll();
			}
		}

		return [ItemItem::get(ItemItem::MINECART, 0, 1)];
	}
}
