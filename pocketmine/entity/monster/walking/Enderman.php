<?php

/*
 *      ___                                          _
 *    /   | ____ ___  ______ _____ ___  ____ ______(_)___  ___
 *   / /| |/ __ `/ / / / __ `/ __ `__ \/ __ `/ ___/ / __ \/ _ \
 *  / ___ / /_/ / /_/ / /_/ / / / / / / /_/ / /  / / / / /  __/
 * /_/  |_\__, /\__,_/\__,_/_/ /_/ /_/\__,_/_/  /_/_/ /_/\___/
 *          /_/
 *
 * Author - MaruselPlay
 * VK - https://vk.com/maruselplay
 *
 *
 */

namespace pocketmine\entity\monster\walking;

use pocketmine\entity\monster\WalkingMonster;
use pocketmine\entity\Creature;
use pocketmine\entity\Entity;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\math\Vector3;
use pocketmine\Player;
use pocketmine\level\particle\PortalParticle;
use pocketmine\item\enchantment\Enchantment;

class Enderman extends WalkingMonster{

	const NETWORK_ID = 38;

	public float $width = 0.72;
	public float $height = 3;
	private $angry = 0;

	public function getSpeed(){
		return $this->getTarget() instanceof Entity ? 1.6 : 1;
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(40);
		$this->setHealth(40);
	}

	public function getName(){
		return "Enderman";
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return $force and $entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure());
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0){
			if($this->distance($player) <= 1.3){
				$ev = new EntityDamageByEntityEvent($this, $player, EntityDamageEvent::CAUSE_ENTITY_ATTACK, 6);
				$player->attack($ev->getFinalDamage(), $ev);
				$this->attackDelay = 20;
			}
		}
	}

	public function randomFloat($min = -0.8, $max = 0.8) {
		return $min + mt_rand() / mt_getrandmax() * ($max - $min);
	}

	public function entityBaseTick($tickDiff = 1, $EnchantL = 0){
		$hasUpdate = parent::entityBaseTick($tickDiff, $EnchantL);

		if(mt_rand(0, 100) == 1){
			$x = $this->x + mt_rand(1, 10);
			$z = $this->z + mt_rand(1, 10);
			$y = $this->getLevel()->getHighestBlockAt($x, $z) + 1;
			for($i = 0; $i < 30; $i++){
				$this->getLevel()->addParticle(new PortalParticle(new vector3($x + $this->randomFloat(), $y + $this->randomFloat(-0.8, 2.5), $z + $this->randomFloat())));
			}
			$this->teleport($this->getLevel()->getSafeSpawn(new Vector3($x, $y, $z)));
			for($i = 0; $i < 30; $i++){
				$this->getLevel()->addParticle(new PortalParticle(new vector3($x + $this->randomFloat(), $y + $this->randomFloat(-0.8, 2.5), $z + $this->randomFloat())));
			}
		}

		return $hasUpdate;
	}

	public function getDrops(){
		$cause = $this->lastDamageCause;
		$drops = [];
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
				$count = mt_rand(0, 2 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::ENDER_PEARL, 0, $count);
				}
			}
		}
		return $drops;
	}

}
