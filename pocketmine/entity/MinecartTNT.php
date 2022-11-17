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
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity;

use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageByChildEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\ExplosionPrimeEvent;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\block\Block;
use pocketmine\level\Explosion;
use pocketmine\level\Position;
use pocketmine\item\Item as ItemItem;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\{CompoundTag};
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;

class MinecartTNT extends Minecart {
	const NETWORK_ID = 97;

	public float $height = 0.7;
    public float $width = 0.98;

    public float $drag = 0.2;
	public float $gravity = 0.3;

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
	 * @return int
	 */
	public function getType(): int{
		return self::TYPE_TNT;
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

	public function explode(){
		$this->server->getPluginManager()->callEvent($ev = new ExplosionPrimeEvent($this, 5, true));
		if(!$ev->isCancelled()){
			$explosion = new Explosion(Position::fromObject($this->add(0, $this->height / 2, 0), $this->level), $ev->getForce(), $this, $ev->dropItem());
			if($ev->isBlockBreaking()){
				$explosion->explodeA();
			}
			$explosion->explodeB();
		}
	}

	public function attack($damage, EntityDamageEvent $source){
		parent::attack($damage, $source);
		if($source->isCancelled()){
			return false;
		}

		if($source instanceof EntityDamageByChildEntityEvent){
			$damager = $source->getDamager();
			if($damager instanceof Player){
				$item = $damager->getInventory()->getItemInHand();
				if($item->getId() === 261 and $item->getEnchantment(Enchantment::TYPE_BOW_FLAME) !== null){
					$this->explode();
					$this->close();
				}
			}
		}elseif($source->getCause() === EntityDamageEvent::CAUSE_LAVA or $source->getCause() === EntityDamageEvent::CAUSE_FALL or $source->getCause() === EntityDamageEvent::CAUSE_FIRE){
			$this->explode();
			$this->close();
		}
	}

	public function getDrops(){
		return [
			ItemItem::get(ItemItem::MINECART, 0, 1),
			Block::get(Block::TNT, 0, 1),
		];
	}
}
