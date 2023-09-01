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

namespace pocketmine\entity\object;

use pocketmine\Player;
use pocketmine\entity\Entity;
use pocketmine\entity\Explosive;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\ExplosionPrimeEvent;
use pocketmine\level\Explosion;
use pocketmine\level\Level;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ShortTag;
use pocketmine\network\mcpe\protocol\{LevelEventPacket, AddEntityPacket};

class PrimedTNT extends Entity implements Explosive {
	const NETWORK_ID = self::TNT;

	public float $width = 0.98;
	public float $height = 0.98;

	protected float $gravity = 0.04;
	protected float $drag = 0.02;
	protected float $baseOffset = 0.49;

	protected int $fuse;

	public bool $canCollide = false;

	private bool $dropItem = true;

	public function __construct(Level $level, CompoundTag $nbt, bool $dropItem = true){
		parent::__construct($level, $nbt);
		$this->dropItem = $dropItem;
	}

	public function getName() : string{
		return "PrimedTNT";
	}

	public function attack(EntityDamageEvent $source): bool{
		if($source->getCause() === EntityDamageEvent::CAUSE_VOID){
			return parent::attack($source);
		}
		return false;
	}

	protected function initEntity(){
		parent::initEntity();

    if(isset($this->namedtag->Fuse)){
      $this->fuse = (int) $this->namedtag["Fuse"];
    }else{
      $this->fuse = 80;
    }

		$this->setDataFlag(self::DATA_FLAGS, self::DATA_FLAG_IGNITED, true);
		$this->setDataProperty(self::DATA_FUSE_LENGTH, self::DATA_TYPE_INT, $this->fuse);
	}

	public function canCollideWith(Entity $entity): bool{
		return false;
	}

	public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->Fuse = new ShortTag("Fuse", $this->fuse);
	}

	public function onUpdate(int $currentTick): bool{
		if($this->closed){
      return false;
    }

		if($this->getLevel()->getExplodingTnts() > 2){
			return true;
		}
		$this->getLevel()->addExplodingTnt();

		return parent::onUpdate($currentTick);
	}

	public function entityBaseTick(int $tickDiff = 1): bool{
    if($this->closed){
      return false;
    }

    $hasUpdate = parent::entityBaseTick($tickDiff);

    if($this->fuse % 5 === 0){ //don't spam it every tick, it's not necessary
      $this->setDataProperty(self::DATA_FUSE_LENGTH, self::DATA_TYPE_INT, $this->fuse);
    }

    if($this->isAlive()){
      $this->fuse -= $tickDiff;
			$this->setForceMovementUpdate();

      if($this->fuse <= 0){
				$this->explode();
				$this->close();
      }
    }

    return $hasUpdate or $this->fuse >= 0;
  }

	public function explode(){
		$this->server->getPluginManager()->callEvent($ev = new ExplosionPrimeEvent($this, 4, $this->dropItem));

		if(!$ev->isCancelled()){
			$explosion = new Explosion($this, $ev->getForce(), $this, $ev->dropItem());
			if($ev->isBlockBreaking()){
				$explosion->explodeA();
			}
			$explosion->explodeB();
		}
	}

	public function spawnTo(Player $player){
		$pk = new AddEntityPacket();
		$pk->type = PrimedTNT::NETWORK_ID;
		$pk->eid = $this->getId();
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = $this->motionX;
		$pk->speedY = $this->motionY;
		$pk->speedZ = $this->motionZ;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		parent::spawnTo($player);
	}
}
