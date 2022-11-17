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

use pocketmine\Player;
use pocketmine\entity\monster\WalkingMonster;
use pocketmine\entity\Ageable;
use pocketmine\entity\Entity;
use pocketmine\event\entity\{EntityDamageByEntityEvent, EntityDamageEvent};
use pocketmine\nbt\tag\{CompoundTag, ListTag, DoubleTag, FloatTag, ShortTag};
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\math\Vector3;
use pocketmine\level\Level;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\Potion;
use pocketmine\item\enchantment\Enchantment;

class Witch extends WalkingMonster implements Ageable{
	const NETWORK_ID = 45;

	public float $width = 0.6;
	public float $height = 1.9;
	public $agrDistance = 20;
	/**
	 * @return string
	 */
	public function getName() : string{
		return "Witch";
	}

	public function getSpeed(){
		return 1;
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return ($entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure())) or $entity instanceof Villager;
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(26);
		$this->setHealth(26);
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0 and $this->distance($player) <= 20){
			$this->attackDelay = 100;
			switch(mt_rand(0, 2)){
				case 0:
				$potion = Potion::WEAKNESS;
				break;
				case 1:
				$potion = Potion::POISON;
				break;
				case 2:
				$potion = Potion::SLOWNESS;
				break;
			}
			$nbt = Entity::createBaseNBT(
	        $this->add(0, $this->getEyeHeight() + 0.5, 0),
            new Vector3(
                -sin($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI),
                sqrt($this->distanceSquared($player) / 10000),
                cos($this->yaw / 180 * M_PI) * cos($this->pitch / 180 * M_PI)
            ),
            $this->yaw,
            $this->pitch + (abs($this->y - $player->y))
        );
				$nbt->PotionId = new ShortTag("PotionId", $potion);

			/** @var Projectile $arrow */
			$snowball = Entity::createEntity("ThrownPotion", $this->level, $nbt, $this);

			$this->server->getPluginManager()->callEvent($launch = new ProjectileLaunchEvent($snowball));
			if($launch->isCancelled()){
				$snowball->kill();
			}else{
				$snowball->spawnToAll();
				$this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_SHOOT, 2849);
			}
		}
	}
	/**
	 * @return array
	 */
	 public function getDrops(){
 		$cause = $this->lastDamageCause;
 		$drops = [];
 		if($cause instanceof EntityDamageByEntityEvent){
 			$damager = $cause->getDamager();
 			if($damager instanceof Player){
 				$lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
 				if(mt_rand(0, 199) < (5 + 2 * $lootingL)){
 					switch(mt_rand(0, 1)){
 						case 0:
 							$drops[] = ItemItem::get(ItemItem::POTION, Potion::REGENERATION, 1);
 							break;
 						case 1:
 							$drops[] = ItemItem::get(ItemItem::POTION, Potion::WEAKNESS, 1);
 							break;
 					}
 				}
 				$count = mt_rand(0, 2 + $lootingL);
 				if($count > 0){
 					$drops[] = ItemItem::get(ItemItem::GLOWSTONE_DUST, 0, $count);
 				}
 				$count = mt_rand(0, 2 + $lootingL);
 				if($count > 0){
 					$drops[] = ItemItem::get(ItemItem::STICK, 0, $count);
 				}
 			}
 		}
 		return $drops;
 	}
}
