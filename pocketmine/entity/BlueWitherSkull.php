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

namespace pocketmine\entity;

use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;
use pocketmine\level\Explosion;
use pocketmine\event\entity\ExplosionPrimeEvent;

class BlueWitherSkull extends Projectile{
  const NETWORK_ID = 91;

  public float $width = 0.25;
  public float $length = 0.25;
  public float $height = 0.25;

  protected float $gravity = 0;
  protected float $drag = 0;

  public function getName() : string{
    return "BlueWitherSkull";
  }

  public function onCollideWithEntity(Entity $entity): void{
    parent::onCollideWithEntity($entity);
    $effect = Effect::getEffect(20);
    $effect->setDuration(20 * 60);
    $effect->setAmplifier(1);
    $entity->addEffect($effect);
  }

  public function onUpdate(int $currentTick): bool{
    if($this->closed){
      return false;
    }

    $hasUpdate = parent::onUpdate($currentTick);

    if($this->age > 1200){
      $this->close();
      return false;
    }

    if($this->isCollided){
      $this->server->getPluginManager()->callEvent($ev = new ExplosionPrimeEvent($this, 2, true));
      if(!$ev->isCancelled()){
        $explosion = new Explosion($this, $ev->getForce(), $this, $ev->dropItem());
        $explosion->explodeA();
        $explosion->explodeB();
      }
      $this->close();
    }
    return $hasUpdate;
  }

  public function spawnTo(Player $player){
    $pk = new AddEntityPacket();
    $pk->type = self::NETWORK_ID;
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
