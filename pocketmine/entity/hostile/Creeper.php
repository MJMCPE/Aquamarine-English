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

namespace pocketmine\entity\hostile;

use pocketmine\entity\behavior\{
    AngerBehavior, LookAtPlayerBehavior, RandomLookaroundBehavior, StrollBehavior
};
use pocketmine\entity\object\Lightning;
use pocketmine\event\entity\CreeperPowerEvent;
use pocketmine\event\entity\ExplosionPrimeEvent;
use pocketmine\level\Explosion;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\SetEntityDataPacket;
use pocketmine\network\mcpe\protocol\LevelEventPacket;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;

class Creeper extends Hostile{

	const NETWORK_ID = self::CREEPER;

	public float $width = 0.6;
	public float $height = 1.8;

	public int $bombTime = 30;
	public bool $startExplosion = false;
	private int $timeSinceIgnited = 0;

	public function initEntity(): void{
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->setMaxHealth(20);
		parent::initEntity();

		if(!isset($this->namedtag->powered)){
			$this->namedtag->powered = new ByteTag("powered", 0);
		}
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, (bool) $this->namedtag["powered"]);
		$this->setDataProperty(self::DATA_FUSE_LENGTH, self::DATA_TYPE_INT, $this->bombTime);
		$this->setDataProperty(self::DATA_SWELL_DIRECTION, self::DATA_TYPE_BYTE, -1);
	}

	public function getName(): string{
		return "Creeper";
	}

	public function getDamage(): int{
		return 0;
	}

	public function getMaxAttackDistance(): float{
		return 2.5;
	}

	public function getMaxArgDistance(): int{
		return 15;
	}

	public function onInteract(Player $player, ItemItem $item): void{
		if($item->getId() === ItemItem::FLINT_AND_STEEL && !$this->startExplosion){
			$this->ignite();
			$item->setDamage($item->getDamage() + 1);
			if($item->getDamage() >= $item->getMaxDurability()){
				$item = ItemItem::get(ItemItem::AIR, 0, 0);
			}
			$player->getInventory()->setItemInHand($item);
		}
		parent::onInteract($player, $item);
	}

	public function ignite(): void{
		$this->level->broadcastLevelEvent($this, LevelEventPacket::EVENT_SOUND_IGNITE);
		$this->setDataProperty(self::DATA_SWELL_DIRECTION, self::DATA_TYPE_BYTE, 1);
		$this->setDataProperty(self::DATA_FUSE_LENGTH, self::DATA_TYPE_INT, $this->bombTime);
		$this->startExplosion = true;
	}

	public function deIgnite(): void{
		$this->startExplosion = false;
		$this->bombTime = 30;
		$this->setDataProperty(self::DATA_SWELL_DIRECTION, self::DATA_TYPE_BYTE, -1);
		$this->setDataProperty(self::DATA_SWELL, self::DATA_TYPE_BYTE, 0);
		$this->setDataProperty(self::DATA_OLD_SWELL, self::DATA_TYPE_BYTE, 0);
	}

	public function explode(): void{
		$this->server->getPluginManager()->callEvent($ev = new ExplosionPrimeEvent($this, $this->isPowered() ? 5 : 3, true));
		if(!$ev->isCancelled()){
			$explosion = new Explosion($this, $ev->getForce(), $this, $ev->dropItem());
			if($ev->isBlockBreaking()){
				$explosion->explodeA();
			}
			$explosion->explodeB();
		}
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);

		if($this->startExplosion){
			$this->timeSinceIgnited += $tickDiff;
			if($this->timeSinceIgnited === 1){
				$this->level->broadcastLevelEvent($this, LevelEventPacket::EVENT_SOUND_IGNITE);
				$this->setDataProperty(self::DATA_SWELL_DIRECTION, self::DATA_TYPE_BYTE, 1);
			}
			$this->setDataProperty(self::DATA_FUSE_LENGTH, self::DATA_TYPE_INT, $this->bombTime - $this->timeSinceIgnited);
			$this->setDataProperty(self::DATA_SWELL, self::DATA_TYPE_BYTE, $this->timeSinceIgnited);
			$this->setDataProperty(self::DATA_OLD_SWELL, self::DATA_TYPE_BYTE, max(0, $this->timeSinceIgnited - 1));
			if($this->timeSinceIgnited >= $this->bombTime){
				$this->explode();
				$this->startExplosion = false;
				$this->close();
			}
		} else {
			$this->timeSinceIgnited = 0;
		}

		return $hasUpdate;
	}

	public function setPowered(bool $powered, Lightning $lightning = null): void{
		$cause = $powered ? ($lightning ? CreeperPowerEvent::CAUSE_LIGHTNING : CreeperPowerEvent::CAUSE_SET_ON) : CreeperPowerEvent::CAUSE_SET_OFF;
		$this->server->getPluginManager()->callEvent($ev = new CreeperPowerEvent($this, $lightning, $cause));

		if(!$ev->isCancelled()){
			$this->namedtag->powered = new ByteTag("powered", (int) $powered);
			$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, $powered);
		}
	}

	public function isPowered(): bool{
		return (bool) $this->namedtag["powered"];
	}

	public function getXpDropAmount(): int{
		return 5;
	}

	public function getDrops(): array{
		$lootingL = 0;
		if($this->lastDamageCause instanceof EntityDamageByEntityEvent && ($damager = $this->lastDamageCause->getDamager()) instanceof Player){
			$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
		}
		return [ItemItem::get(ItemItem::GUNPOWDER, 0, mt_rand(1, 2 + $lootingL))];
	}
}
