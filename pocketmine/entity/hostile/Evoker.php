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
use pocketmine\tile\Skull as SkullTile;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior, PanicBehavior};

class Evoker extends Hostile {
	const NETWORK_ID = self::EVOCATION_ILLAGER;

	public float $width = 0.6;
	public float $height = 1.9;

	public int $fangs = 0;
	public int $attackDelay = 0;

	public function getName(): string{
		return "Evoker";
	}

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
    $this->setMaxHealth(24);
		parent::initEntity();
	}

  public function getDamage(): int{
    return 7;
  }

  public function getMaxAttackDistance(): float{
    return 5;
  }

  public function getMaxArgDistance(): int{
    return 25;
  }

	public function onAttack(EntityDamageEvent $source): bool{
		if($this->attackDelay > 0){
			return false;
		}
		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_EVOKER_SPELL, true);
		$this->fangs = 20 * 3;
		$this->attackDelay = 20 * mt_rand(5, 15);
		return true;
	}

	public function entityBaseTick($tickDiff = 1, $EnchantL = 0){
		$hasUpdate = parent::entityBaseTick($tickDiff);
		$this->attackDelay--;
		$this->fangs--;
		if($this->fangs <= 0){
			$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_EVOKER_SPELL, false);
		}
		return $hasUpdate;
	}

	public function getDrops(): array{
		$drops[] = ItemItem::get(ItemItem::EMERALD, 0, mt_rand(0, 3));
		$drops[] = ItemItem::get(ItemItem::TOTEM, 0, 1);
		$drops[] = ItemItem::get(ItemItem::MOB_HEAD, SkullTile::TYPE_DRAGON, 1);

		return $drops;
	}

  public function getXpDropAmount(): int{
    return 10;
  }
}
