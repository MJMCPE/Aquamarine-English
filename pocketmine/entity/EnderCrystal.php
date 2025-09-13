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
 * @link https://vk.com/maruselplay
 * @link https://github.com/MaruselPlay
 *
 *
 */

namespace pocketmine\entity;

use pocketmine\Player;
use pocketmine\level\Level;
use pocketmine\entity\Entity;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\level\{Position, Explosion};
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\ExplosionPrimeEvent;
use pocketmine\network\mcpe\protocol\AddEntityPacket;

class EnderCrystal extends Entity{

	public const int NETWORK_ID = self::ENDER_CRYSTAL;

	public float $height = 1;
	public float $width = 1;
	private bool $dropItem = true;
	private bool $needExplode = false;
	private bool $hasBottom = false;

	public function __construct(Level $level, CompoundTag $nbt){
		parent::__construct($level, $nbt);
		if(isset($this->namedtag->hasBottom)){
			$this->setShowBottom((bool) $this->namedtag["hasBottom"]);
		}
	}
	
  public function saveNBT(): void{
		$this->namedtag->hasBottom = new ByteTag("hasBottom", $this->isShowBottom());
		parent::saveNBT();
	}
	/**
	 * @return string
	 */
	public function getName() : string{
		return "Ender Crystal";
	}

	public function onUpdate(int $currentTick): bool{
		if($this->needExplode){
			$this->explode();
			$this->close();
		}
		return false;
	}

	public function attack(EntityDamageEvent $source): bool{
		parent::attack($source);

		if($source->isCancelled()){
			return false;
		}

		if($source->getCause() === EntityDamageEvent::CAUSE_ENTITY_EXPLOSION and $source->getDamager()->getId() === $this->getId()){
			return false;
		}

		$this->needExplode = true;
		$this->scheduleUpdate();

		return true;
	}

	public function setShowBottom($value = true): void{
		$this->hasBottom = $value;
		$this->setDataFlag(Entity::DATA_FLAGS, self::DATA_FLAG_SHOW_BOTTOM, $value);
	}

	public function isShowBottom(): bool{
		return $this->hasBottom;
	}

	public function explode(): void{
		$this->server->getPluginManager()->callEvent($ev = new ExplosionPrimeEvent($this, 4, $this->dropItem));
		if(!$ev->isCancelled()){
			$explosion = new Explosion(Position::fromObject($this->add(0, $this->height / 2, 0), $this->level), $ev->getForce(), $this, $ev->dropItem());
			if($ev->isBlockBreaking()){
				$explosion->explodeA();
			}
			$explosion->explodeB();
		}
	}

	public function spawnTo(Player $player): void{
		parent::spawnTo($player);

		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = self::NETWORK_ID;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = 0;
		$pk->speedY = 0;
		$pk->speedZ = 0;
		$pk->yaw = 0;
		$pk->pitch = 0;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);
	}
}
