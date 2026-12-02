<?php

declare(strict_types=1);

namespace pocketmine\entity\utility;

use pocketmine\entity\Animal;
use pocketmine\entity\Attribute;
use pocketmine\entity\behavior\{GuardBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior};
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\network\mcpe\protocol\EntityEventPacket;

class IronGolem extends Animal {
	public const int NETWORK_ID = self::IRON_GOLEM;

	// vanilla hitbox: the 2.7 height lets lava two blocks over a hopper burn the head
	public float $width = 1.4;
	public float $height = 2.7;

	public float $drag = 0.2;

	public function initEntity(): void{
		$this->addBehavior(new GuardBehavior($this, 1.3));
		$this->addBehavior(new StrollBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->setMaxHealth(100);
		parent::initEntity();
		// full knockback resistance: water streams in farms push it smoothly instead of bouncing it around
		$this->getAttributeMap()->getAttribute(Attribute::KNOCKBACK_RESISTANCE)->setValue(1.0);
	}

	public function getName(): string{
		return "IronGolem";
	}

	public function getDamage(): int{
		return mt_rand(7, 21);
	}

	public function getMaxAttackDistance(): float{
		return 2.2;
	}

	public function getMaxArgDistance(): int{
		return 24;
	}

	public function onAttack(EntityDamageEvent $source){
		$pk = new EntityEventPacket();
		$pk->eid = $this->getId();
		$pk->event = EntityEventPacket::ARM_SWING;
		$this->server->broadcastPacket($this->hasSpawned, $pk);
	}

	public function getDrops(): array{
		// Not affected by Looting.
		$drops = [ItemItem::get(ItemItem::IRON_INGOT, 0, mt_rand(3, 5))];
		$drops[] = ItemItem::get(ItemItem::POPPY, 0, mt_rand(0, 2));
		return $drops;
	}
}
