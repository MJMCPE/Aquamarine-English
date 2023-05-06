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

namespace pocketmine\entity\neutral;

use pocketmine\entity\Monster;
use pocketmine\Player;
use pocketmine\item\Item as ItemItem;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\level\sound\EndermanTeleportSound;
use pocketmine\level\particle\PortalParticle;
use pocketmine\math\Vector3;
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior};

class Enderman extends Neutral {
	const NETWORK_ID = self::ENDERMAN;

	public float $width = 0.6;
	public float $height = 2.9;

	public function initEntity(){
		$this->addBehavior(new AngerBehavior($this, 3));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
    $this->setMaxHealth(40);
		parent::initEntity();
	}

  public function getDamage(): int{
    return match($this->getLevel()->getServer()->getDifficulty()){
      1 => 4,
      2 => 7,
      3 => 10,
      default => 0
    };
  }

	public function randomFloat($min = -0.8, $max = 0.8){
		return $min + mt_rand() / mt_getrandmax() * ($max - $min);
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);

		if(mt_rand(0, 200) === 1){
			$x = $this->getFloorX() + mt_rand(1, 10);
			$z = $this->getFloorZ() + mt_rand(1, 10);
			$y = $this->getLevel()->getHighestBlockAt($x, $z) + 1;
			for($i = 0; $i < 30; $i++){
				$this->getLevel()->addParticle(new PortalParticle(new vector3($x + $this->randomFloat(), $y + $this->randomFloat(-0.8, 2.5), $z + $this->randomFloat())));
			}
			for($i = 0; $i < 30; $i++){
				$this->getLevel()->addParticle(new PortalParticle(new vector3($x + $this->randomFloat(), $y + $this->randomFloat(-0.8, 2.5), $z + $this->randomFloat())));
			}
			$this->getLevel()->addSound(new EndermanTeleportSound($this));
			$this->teleport($this->getLevel()->getSafeSpawn(new Vector3($x, $y, $z)));
			$this->getLevel()->addSound(new EndermanTeleportSound($this));
		}

		return $hasUpdate;
	}

  public function getMaxAttackDistance(): float{
    return 1.2;
  }

  public function getMaxArgDistance(): int{
    return 30;
  }

  public function getDrops(): array{
		$cause = $this->lastDamageCause;
		$drops = [];
    $lootingL = 0;
    if($cause instanceof EntityDamageByEntityEvent){
      if($damager instanceof Player){
				$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
			}
    }
    $drops[] = ItemItem::get(ItemItem::ENDER_PEARL, 0, mt_rand(0, 2 + $lootingL));
		return $drops;
	}

	public function getName(): string{
		return "Enderman";
	}

  public function getXpDropAmount(): int{
    return 5;
  }
}
