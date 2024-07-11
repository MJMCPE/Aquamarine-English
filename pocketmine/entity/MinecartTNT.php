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

class MinecartTNT extends Minecart{
	const NETWORK_ID = 97;

  public function initEntity(): void{
    $this->setMaxHealth(6);
    $this->setHealth($this->getMaxHealth());
    parent::initEntity();
  }

	public function getName(): string{
		return "Minecart TNT";
	}

	public function getType(): int{
		return self::TYPE_TNT;
	}

	public function onInteract(Player $player, ItemItem $item){
		if($item->getId() === ItemItem::FLINT_AND_STEEL){
			$this->explode();
			$this->close();
      $item->setDamage($item->getDamage() + 1);
      if($item->getDamage() >= $item->getMaxDurability()){
        $item = ItemItem::get(ItemItem::AIR, 0, 0);
      }
			$player->getInventory()->setItemInHand($item);
    }
		parent::onInteract($player, $item);
	}

	public function explode(): void{
		$this->server->getPluginManager()->callEvent($ev = new ExplosionPrimeEvent($this, 5, true));
		if(!$ev->isCancelled()){
			$explosion = new Explosion(Position::fromObject($this->add(0, $this->height / 2, 0), $this->level), $ev->getForce(), $this, $ev->dropItem());
			if($ev->isBlockBreaking()){
				$explosion->explodeA();
			}
			$explosion->explodeB();
		}
	}

	public function attack(EntityDamageEvent $source): bool{
		parent::attack($source);
		if($source->isCancelled()){
			return false;
		}

		if($source instanceof EntityDamageByChildEntityEvent){
			$damager = $source->getChild();
			if($damager instanceof Arrow){
				if($damager->isOnFire()){
					$this->explode();
					$this->close();
				}
			}
		}elseif($source->getCause() === EntityDamageEvent::CAUSE_LAVA or $source->getCause() === EntityDamageEvent::CAUSE_FALL or $source->getCause() === EntityDamageEvent::CAUSE_FIRE){
			$this->explode();
			$this->close();
		}
		return true;
	}

	public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::MINECART, 0, 1),
			ItemItem::get(Block::TNT, 0, 1),
		];
	}
}
