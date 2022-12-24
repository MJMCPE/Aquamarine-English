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

namespace pocketmine\entity;

use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;
use pocketmine\level\Level;
use pocketmine\level\Explosion;
use pocketmine\level\Position;
use pocketmine\entity\Projectile;
use pocketmine\entity\Entity;
use pocketmine\entity\Effect;
use pocketmine\event\entity\ExplosionPrimeEvent;

class BlackWitherSkull extends Projectile{
  const NETWORK_ID = 89;

  public float $width = 0.25;
  public float $length = 0.25;
  public float $height = 0.25;

  protected float $gravity = 0;
  protected float $drag = 0;
  private $near = null;

  public function getName() : string{
    return "BlackWitherSkull";
  }

  public function onCollideWithEntity(Entity $entity){
    parent::onCollideWithEntity($entity);
    $effect = Effect::getEffect(20);
    $effect->setDuration(20 * 60);
    $effect->setAmplifier(1);
    $entity->addEffect($effect);
  }

  public function onUpdate(int $currentTick): bool{
    $hasUpdate = parent::onUpdate($currentTick);
    if($this->closed){
      return false;
    }

    foreach($this->getLevel()->getPlayers() as $player){
      if($this->distance($player) < 50){
        $this->near = $player;
      }
    }

    if($this->near === null){
      $this->kill();
      return true;
    }

    if($this->age > 1200 or $this->isCollided){
      $this->server->getPluginManager()->callEvent($ev = new ExplosionPrimeEvent($this, 0.8, true));
      if(!$ev->isCancelled()){
        $explosion = new Explosion($this, $ev->getForce(), $this, $ev->dropItem());
        $explosion->explodeB();
      }
      $this->kill();
      $hasUpdate = true;
    }
    return $hasUpdate;
  }

  public function spawnTo(Player $player){
    $pk = new AddEntityPacket();
    $pk->type = BlackWitherSkull::NETWORK_ID;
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
