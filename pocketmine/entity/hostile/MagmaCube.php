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

use pocketmine\Player;
use pocketmine\entity\{Effect, Entity};
use pocketmine\item\Item as ItemItem;
use pocketmine\event\entity\{EntityDamageEvent, EntityDamageByEntityEvent};
use pocketmine\level\Level;
use pocketmine\level\particle\DestroyBlockParticle;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\math\Vector3;
use pocketmine\block\SlimeBlock;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\entity\behavior\{JumpBehavior, RandomLookaroundBehavior, AngerJumpBehavior};

class MagmaCube extends Slime {
	const NETWORK_ID = self::MAGMA_CUBE;

	const SIZE_TINY = 1;
	const SIZE_SMALL = 2;
	const SIZE_BIG = 4;

	public float $width = 0.51;
	public float $height = 0.51;

	private int $slimeSize = 1;

	public function getName(): string{
		return "MagmaCube";
	}

	public function fall($fallDistance){
		if($fallDistance > 5){
			$this->getLevel()->addParticle(new DestroyBlockParticle($this, $this->getLevel()->getBlock($this->floor()->subtract(0, 1, 0))));
		}
		if($this->isInsideOfWater()){
			return;
		}
		$damage = ceil($fallDistance - 5 - ($this->hasEffect(Effect::JUMP) ? $this->getEffect(Effect::JUMP)->getEffectLevel() : 0));

		//Get the block directly beneath the player's feet, check if it is a slime block
		if($this->getLevel()->getBlock($this->floor()->subtract(0, 1, 0)) instanceof SlimeBlock){
			$damage = 0;
		}
		if($damage > 0){
			$ev = new EntityDamageEvent($this, EntityDamageEvent::CAUSE_FALL, $damage);
			$this->attack($ev);
		}
	}

	public function initEntity(){
		$this->addBehavior(new AngerJumpBehavior($this));
		$this->addBehavior(new JumpBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		parent::initEntity();

		if(!isset($this->namedtag->Size)){
			$this->setSlimeSize();
      $this->namedtag->Size = new IntTag("Size", $this->slimeSize);
    }else{
			$this->setSlimeSize((int) $this->namedtag["Size"]);
		}
	}

	public function getSlimeSize(): int{
    return $this->slimeSize;
  }

  public function setSlimeSize(int $size = null){
    if($size === null or !in_array($size, [self::SIZE_TINY, self::SIZE_SMALL, self::SIZE_BIG])){
      $sizes = [self::SIZE_TINY, self::SIZE_SMALL, self::SIZE_BIG];
			$size = $sizes[array_rand($sizes)];
    }
    $this->slimeSize = $size;
    $this->setMaxHealth($this->getHealthFromSize());
		$this->setScale($this->slimeSize);
  }

  public function getHealthFromSize() : int{
		return match($this->slimeSize){
			self::SIZE_TINY => 1,
			self::SIZE_SMALL => 4,
			self::SIZE_BIG => 16,
			default => 3,
		};
  }

	public function getDamage(): int{
    return match($this->getLevel()->getServer()->getDifficulty()){
      1 => match($this->slimeSize){
				self::SIZE_BIG => 3,
				self::SIZE_SMALL => 2,
				self::SIZE_TINY => 0
			},
      2 => match($this->slimeSize){
				self::SIZE_BIG => 4,
				self::SIZE_SMALL => 2,
				self::SIZE_TINY => 0
			},
      3 => match($this->slimeSize){
				self::SIZE_BIG => 6,
				self::SIZE_SMALL => 3,
				self::SIZE_TINY => 0
			},
      default => 0
    };
  }

  public function getMaxAttackDistance(): float{
    return 1;
  }

  public function getMaxArgDistance(): int{
    return 15;
  }

  public function getXpDropAmount(): int{
		return match($this->slimeSize){
			self::SIZE_TINY => 1,
			self::SIZE_SMALL => 2,
			self::SIZE_BIG => 4,
			default => parent::getXpDropAmount(),
		};
    return parent::getXpDropAmount();
  }

  public function saveNBT(){
    parent::saveNBT();
    $this->namedtag->Size = new IntTag("Size", $this->slimeSize);
  }

	public function getDrops(): array{
		if($this->slimeSize !== self::SIZE_TINY){
			$nbt = Entity::createBaseNBT($this, new Vector3(0, 0, 0), 0, 0);
			$nbt->Size = new IntTag("Size", $this->slimeSize === self::SIZE_BIG ? self::SIZE_SMALL : self::SIZE_TINY);
			$count = $this->slimeSize === self::SIZE_BIG ? 2 : 4;
			for($i = 0; $i < $count; $i++){
				$slime = Entity::createEntity("MagmaCube", $this->getLevel(), $nbt);
				$slime->spawnToAll();
			}
			return [];
		}
		$cause = $this->lastDamageCause;
		$drops = [];
		$lootingL = 0;
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getInventory()->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
			}
		}

		$drops[] = ItemItem::get(ItemItem::MAGMA_CREAM, 0, mt_rand(1, 2 + $lootingL));

		return $drops;
	}
}
