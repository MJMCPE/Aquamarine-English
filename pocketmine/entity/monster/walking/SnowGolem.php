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
use pocketmine\entity\Projectile;
use pocketmine\entity\ProjectileSource;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\item\Item;
use pocketmine\level\Level;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\Player;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\Item as ItemItem;
use pocketmine\math\Vector3;
use pocketmine\entity\Creature;
use pocketmine\entity\Shearable;
use pocketmine\nbt\tag\ListTag;

class SnowGolem extends WalkingMonster{

	const NETWORK_ID = 21;

	public float $width = 0.6;
	public float $height = 1.8;
	public $agrDistance = 20;

	public function getSpeed(){
		return 1;
	}

	public function __construct(Level $level, CompoundTag $nbt){
		$nbt->Pumpkin = new ByteTag("Pumpkin", 1);
		parent::__construct($level, $nbt);
	}

	public function initEntity(){
		parent::initEntity();
		$this->setMaxHealth(4);
		$this->setHealth(4);
	}

	public function getName(){
		return "SnowGolem";
	}

	public function canDoAgr(Entity $entity, bool $force = false): bool{
		return $entity instanceof WalkingMonster and !$entity instanceof SnowGolem;
	}

	public function attackEntity(Entity $player){
		if($this->attackDelay <= 0 and $this->distance($player) <= 20){
			$this->attackDelay = 5;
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

			/** @var Projectile $arrow */
			$snowball = Entity::createEntity("Snowball", $this->level, $nbt, $this);

			$this->server->getPluginManager()->callEvent($launch = new ProjectileLaunchEvent($snowball));
			if($launch->isCancelled()){
				$snowball->kill();
			}else{
				$snowball->spawnToAll();
				$this->getLevel()->broadcastLevelSoundEvent($this, LevelSoundEventPacket::SOUND_SHOOT, 2849);
			}
		}
	}

	public function getDrops(){
		$cause = $this->lastDamageCause;
		$drops = [];
		if($cause instanceof EntityDamageByEntityEvent){
			$damager = $cause->getDamager();
			if($damager instanceof Player){
				$lootingL = $damager->getItemInHand()->getEnchantmentLevel(Enchantment::TYPE_WEAPON_LOOTING);
				$count = mt_rand(2, 3 + $lootingL);
				if($count > 0){
					$drops[] = ItemItem::get(ItemItem::SNOWBALL, 0, $count);
				}
			}
		}
		return $drops;
	}
}
