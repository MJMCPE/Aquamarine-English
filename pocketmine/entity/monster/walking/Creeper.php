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
use pocketmine\entity\Entity;
use pocketmine\entity\Explosive;
use pocketmine\event\entity\ExplosionPrimeEvent;
use pocketmine\level\Explosion;
use pocketmine\level\Position;
use pocketmine\level\Level;
use pocketmine\Player;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\event\entity\CreeperPowerEvent;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\SetEntityDataPacket;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\network\mcpe\protocol\AddEntityPacket;

class Creeper extends WalkingMonster implements Explosive{

	const NETWORK_ID = 33;

	const DATA_SWELL = 19;
	const DATA_SWELL_OLD = 20;
	const DATA_SWELL_DIRECTION = 21;

	public $width = 0.7;
	public $height = 1.7;
	protected $bombTime = 30;
	public $startExplosion = false;
	public $agrDistance = 15;

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(20);
		$this->setHealth(20);
	}

	public function spawnTo(Player $player){
		Entity::spawnTo($player);
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = 2849;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = 0;
		$pk->speedY = 0;
		$pk->speedZ = 0;
		$pk->yaw = $this->yaw;
		$pk->pitch = $this->pitch;
		$pk->metadata = [
			0 => [7, 8590458880],
			1 => [2, 1],
			2 => [2, 0],
			3 => [0, 0],
			4 => [4, null],
			5 => [7, -1],
			7 => [1, 300],
			8 => [2, 0],
			9 => [0, 0],
			10 => [0, 0],
			19 => [0, 0],
			20 => [0, 0],
			21 => [0, 255],
			22 => [0, 0],
			38 => [7, 0],
			39 => [3, 1],
			43 => [1, 300],
			44 => [2, 0],
			45 => [0, 0],
			46 => [2, 0],
			47 => [2, 0],
			54 => [3, 0.80000001192093],
			55 => [3, 1.7999999523163],
			57 => [8, [0, 0, 0]],
			58 => [0, 0],
			59 => [3, 0],
			60 => [3, 0],
			70 => [0, 0],
			71 => [4, null],
			72 => [4, null],
			73 => [0, 1],
			74 => [0, 0],
			75 => [2, 0],
			76 => [2, 0],
			77 => [2, 0],
			78 => [2, -1]
    ];
		$player->dataPacket($pk);

		$pk = new SetEntityDataPacket();
		$pk->eid = $this->getId();
		$pk->metadata = [
			0 => [7, 8590459904],
			56 => [2, 29]
		];
		foreach($this->getLevel()->getServer()->getOnlinePlayers() as $p){
			$p->dataPacket($pk);
		}

		//[entityUniqueId] => -17179868950
	}

	public function attack($damage, EntityDamageEvent $source){
		parent::attack($damage, $source);
		$pk = new SetEntityDataPacket();
		$pk->eid = $this->getId();
		$pk->metadata = [
			0 => [7, 8590459904],
			56 => [2, 29]
		];
		foreach($this->getLevel()->getServer()->getOnlinePlayers() as $p){
			$p->dataPacket($pk);
		}
	}

	public function explode() {
		$this->server->getPluginManager()->callEvent($ev = new ExplosionPrimeEvent($this, $this->isPowered() ? 5 : 3, true));
		if(!$ev->isCancelled()){
			$explosion = new Explosion($this, $ev->getForce(), $this, $ev->dropItem());
			if($ev->isBlockBreaking()){
				$explosion->explodeA();
			}
			$explosion->explodeB();
		}
	}

	public function attackEntity(Entity $player){
		if($this->distance($player) <= 2){
			$this->startExplosion = true;
		}else{
			$this->startExplosion = false;
		}
	}

	public function getSpeed(){
		return $this->getTarget() instanceof Entity ? 1.3 : 0.9;
	}

	public function canDoAgr(Entity $entity, $strict = false): bool{
		return ($entity instanceof Player and ($entity->isSurvival() or $entity->isAdventure()));
	}

	public function entityBaseTick($tickDiff = 1, $EnchantL = 0){
		$hasUpdate = parent::entityBaseTick($tickDiff);
		if($this->startExplosion){
			if($this->bombTime > 0){
				$this->setImmobile();
				if($this->bombTime == 30){
					$this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_FUSE, 2849);
				}
				$this->bombTime--;
			}else{
				$this->explode();
				$this->startExplosion = false;
				$this->kill();
				$this->close();
			}
		}else{
			$this->bombTime = 30;
			$this->setImmobile(false);
		}
		return $hasUpdate;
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
			 $count = mt_rand(1, 3 + $lootingL);
			 if($count > 0){
				 $drops[] = ItemItem::get(ItemItem::GUNPOWDER, 0, $count);
			 }
		 }
	}

	 return $drops;
 }

	/**
	 * @return string
	 */
	public function getName() : string {
		return "Creeper";
	}

	/**
	 * @return bool
	 */
	public function isPowered() : bool{
 		return (int) $this->namedtag["powered"] > 0;
 	}

	public function setPowered(bool $powered, Lightning $lightning = null){
		if($lightning != null){
			$powered = true;
			$cause = CreeperPowerEvent::CAUSE_LIGHTNING;
		}else{
			$cause = $powered ? CreeperPowerEvent::CAUSE_SET_ON : CreeperPowerEvent::CAUSE_SET_OFF;
		}

		$this->getLevel()->getServer()->getPluginManager()->callEvent($ev = new CreeperPowerEvent($this, $lightning, $cause));

		if(!$ev->isCancelled()){
			$this->namedtag->powered = new ByteTag("powered", $powered ? 1 : 0);
			$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_POWERED, $powered);
		}
	}
}
