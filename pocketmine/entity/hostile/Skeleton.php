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
use pocketmine\entity\projectile\ProjectileSource;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\item\Item as ItemItem;
use pocketmine\Player;
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, PanicBehavior};

class Skeleton extends Hostile implements ProjectileSource {
	const NETWORK_ID = self::SKELETON;

	public float $width = 0.6;
	public float $height = 1.9;

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
    $this->setMaxHealth(20);
		parent::initEntity();
	}

  public function getDamage(): int{
    return 0;
  }

  public function getMaxAttackDistance(): float{
    return 1.5;
  }

  public function getMaxArgDistance(): int{
    return 20;
  }

	public function getName(): string{
		return "Skeleton";
	}

	public function spawnTo(Player $player): void{
		parent::spawnTo($player);

		$pk = new MobEquipmentPacket();
		$pk->eid = $this->getId();
		$pk->item = ItemItem::get(ItemItem::BOW);
		$pk->slot = 10;
		$pk->selectedSlot = 10;

		$player->dataPacket($pk);
	}

	public function getDrops(): array{
		return [
			ItemItem::get(ItemItem::ARROW, 0, mt_rand(0, 2)),
			ItemItem::get(ItemItem::BONE, 0, mt_rand(0, 2))
		];
	}

  public function getXpDropAmount(): int{
    return 5;
  }
}
