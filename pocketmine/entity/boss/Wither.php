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

namespace pocketmine\entity\boss;

use pocketmine\entity\{FlyingAnimal, BlackWitherSkull, BlueWitherSkull, Entity};
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\entity\behavior\{AngerBehavior, StrollBehavior, RandomLookaroundBehavior, LookAtPlayerBehavior};
use pocketmine\event\block\WitherBlockBreakEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\math\Vector3;
use pocketmine\level\sound\MinecraftSound;
use pocketmine\Player;

class Wither extends Boss{
	public const int NETWORK_ID = self::WITHER;

	public float $width = 1;
	public float $height = 3;

	public float $gravity = 0;
	public float $drag = 0.4;

	public int $shootDelay = 0;

	public function getName(): string{
		return "Wither";
	}

	public function initEntity(): void{
		$this->addBehavior(new AngerBehavior($this, 5));
		$this->addBehavior(new RandomLookaroundBehavior($this));
		$this->addBehavior(new LookAtPlayerBehavior($this));
		$this->addBehavior(new StrollBehavior($this));
		$this->setMaxHealth(300);
		parent::initEntity();

		if($this->getHealth() <= 150){
			$this->gravity = 0.04;
		}
	}

	public function isShooting(): bool{
		return true;
	}

	public function attack(EntityDamageEvent $source): bool{
		if(in_array($source->getCause(), [EntityDamageEvent::CAUSE_DROWNING, EntityDamageEvent::CAUSE_LAVA, EntityDamageEvent::CAUSE_FIRE_TICK, EntityDamageEvent::CAUSE_FIRE, EntityDamageEvent::CAUSE_FALL])){
			return false;
		}
		if($this->getHealth() <= 150 and $source->getCause() === EntityDamageEvent::CAUSE_PROJECTILE){
			return false;
		}
		if($this->getHealth() - $source->getDamage() <= 150){
			$this->gravity = 0.04;
			$this->setDataProperty(self::DATA_WITHER_DONE, self::DATA_TYPE_SHORT, 0);
		}

		if(mt_rand(0, 1) === 0){
			$this->breakBlocksAround();
		}
		return parent::attack($source);
	}

	public function breakBlocksAround(): void{
		$minX = (int) floor($this->x - 1);
		$minY = (int) floor($this->y - 0.5);
		$minZ = (int) floor($this->z - 1);
		$maxX = (int) floor($this->x + 1);
		$maxY = (int) floor($this->y + 3);
		$maxZ = (int) floor($this->z + 1);

		$blocksAround = [];

		for($z = $minZ; $z <= $maxZ; ++$z){
			for($x = $minX; $x <= $maxX; ++$x){
				for($y = $minY; $y <= $maxY; ++$y){
					$blocksAround[] = $this->getLevel()->getBlockAt($x, $y, $z);
				}
			}
		}
		$item = ItemItem::get(ItemItem::DIAMOND_PICKAXE);
		$count = 0;
		foreach($blocksAround as $block){
			if($block->getId() !== 0 and $block->isBreakable($item) and $block->getBlastResistance() < 18000000){
				$ev = new WitherBlockBreakEvent($this, $block, $item, true);
				$this->server->getPluginManager()->callEvent($ev);
				if(!$ev->isCancelled()){
					$this->getLevel()->useBreakOn($ev->getBlock(), $item, null, $ev->isCreateParticles());
					$count++;
				}
			}
		}
		if($count > 0){
			$this->getLevel()->addSound(new MinecraftSound($this, "mob.wither.break_block"));
		}
	}

	public function shoot(Entity $entity): void{
		if($this->shootDelay < 40){
			return;
		}
		$this->shootDelay = mt_rand(0, 20);
		$nbt = Entity::createBaseNBT(
			$this->add(0, $this->getEyeHeight(), 0),
			new Vector3(
				-sin($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI),
				-sin($this->pitch / 180 * M_PI),
				cos($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI)
			),
			$this->yaw,
			$this->pitch
		);
		if(mt_rand(0, 20) === 0){
			$skull = new BlueWitherSkull($this->getLevel(), $nbt, $this);
		}else{
			$skull = new BlackWitherSkull($this->getLevel(), $nbt, $this);
		}
		$skull->spawnToAll();
	}

	public function getDamage(): int{
		return 0;
	}

	public function getMaxAttackDistance(): float{
		return 15;
	}

	public function getMaxArgDistance(): int{
		return 48;
	}

	public function getDrops(): array{
		return [ItemItem::get(ItemItem::NETHER_STAR, 0, 1)];
	}

	public function getXpDropAmount(): int{
		return 50;
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);
		if($this->shootDelay < 40){
			$this->shootDelay++;
		}
		return $hasUpdate;
	}

	public function spawnTo(Player $player): void{
		parent::spawnTo($player);
		if($this->getHealth() <= 150){
			$this->setDataProperty(self::DATA_WITHER_DONE, self::DATA_TYPE_SHORT, 0);
		}else{
			$this->setDataProperty(self::DATA_WITHER_DONE, self::DATA_TYPE_SHORT, 1);
		}
		$this->setDataProperty(self::DATA_WITHER_INVULNERABLE_TICKS, self::DATA_TYPE_INT, 0);
	}
}
