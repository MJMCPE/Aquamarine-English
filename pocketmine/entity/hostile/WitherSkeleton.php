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

use pocketmine\entity\Monster;
use pocketmine\item\Item as ItemItem;
use pocketmine\entity\Effect;
use pocketmine\event\entity\{EntityDamageEvent, EntityDamageByEntityEvent};
use pocketmine\item\enchantment\Enchantment;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\Player;
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior};

class WitherSkeleton extends Hostile {
	const NETWORK_ID = self::WITHER_SKELETON;

	public float $width = 0.7;
	public float $height = 2.4;

	public function getName(): string{
		return "Wither Skeleton";
	}

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this, 2.5));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->setMaxHealth(20);
		parent::initEntity();
	}

	public function getDamage(): int{
    return match($this->getLevel()->getServer()->getDifficulty()){
      1 => 5,
      2 => 8,
      3 => 12,
      default => 0
    };
  }

	public function getMaxAttackDistance(): float{
    return 1;
  }

	public function getMaxArgDistance(): int{
    return 20;
  }

	public function onAttack(EntityDamageEvent $source){
		$source->getEntity()->addEffect(Effect::getEffect(Effect::WITHER)->setDuration(20 * 20)->setAmplifier(1));
	}

	public function getDrops(): array{
		$cause = $this->lastDamageCause;
		$drops = [];
    $lootingL = 0;
    if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
      if($damager instanceof Player){
				if($damager->isAlive()){
					$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
				}
			}
    }
		if(mt_rand(1, 200) <= (5 + 2 * $lootingL)){
			$drops[] = ItemItem::get(ItemItem::SKULL, 1, 1);
		}
		$drops[] = ItemItem::get(ItemItem::BONE, 0, mt_rand(0, 2 + $lootingL));
		$drops[] = ItemItem::get(ItemItem::COAL, 0, mt_rand(0, 1 + $lootingL));

		return $drops;
	}

	public function spawnTo(Player $player){
		parent::spawnTo($player);
		$pk = new MobEquipmentPacket();
		$pk->eid = $this->getId();
		$pk->item = new ItemItem(272);
		$pk->slot = 0;
		$pk->selectedSlot = 0;
		$player->dataPacket($pk);
	}

  public function getXpDropAmount(): int{
    return 5;
  }
}
