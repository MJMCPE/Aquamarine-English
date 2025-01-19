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

declare(strict_types=1);

namespace pocketmine\entity\projectile;

use pocketmine\block\Water;
use pocketmine\entity\Entity;
use pocketmine\entity\Projectile;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\player\fish\FishingRodCaughtEntityEvent;
use pocketmine\event\player\fish\FishingRodCaughtFishEvent;
use pocketmine\event\player\fish\FishingRodHookedEntityEvent;
use pocketmine\item\FishingRod;
use pocketmine\item\Item as ItemItem;
use pocketmine\item\ItemIds;
use pocketmine\level\particle\GenericParticle;
use pocketmine\level\particle\Particle;
use pocketmine\math\Math;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\network\mcpe\protocol\EntityEventPacket;
use pocketmine\network\mcpe\protocol\SetEntityLinkPacket;
use pocketmine\Player;
use function cos;
use function floor;
use function lcg_value;
use function mt_rand;
use function sin;
use const M_PI;

class FishingHook extends Projectile{
  public const NETWORK_ID = self::FISHING_HOOK;

  private const int STATE_FLYING = 0;
  private const int STATE_HOOKED_ENTITY = 1;
  private const int STATE_BOBBING = 2;

  public float $width = 0.25;
  public float $height = 0.25;
  public float $gravity = 0.1;

  public float $drag = 0.05;

  private ?Entity $hookedEntity = null;

  private int $ticksCatchable = 0;
  private int $ticksCaughtDelay = 0;
  private int $ticksCatchableDelay = 0;
  private float $fishApproachAngle = 0;
  private int $ticksInGround = 0;
  private int $state = self::STATE_FLYING;

  public function handleHookCasting(float $x, float $y, float $z, float $f1, float $f2): void{
    $f = sqrt($x * $x + $y * $y + $z * $z);
    if($f == 0){
      return;
    }

    $x /= $f;
    $y /= $f;
    $z /= $f;
    $x += Math::randomGaussian() * 0.0075 * $f2;
    $y += Math::randomGaussian() * 0.0075 * $f2;
    $z += Math::randomGaussian() * 0.0075 * $f2;
    $x *= $f1;
    $y *= $f1;
    $z *= $f1;

    $this->setMotion($this->getMotion()->add($x, $y, $z));
  }

  public function attack(EntityDamageEvent $source): bool{
    if($source instanceof EntityDamageByEntityEvent){
      return false;
    }
    return parent::attack($source);
  }
  
  public function onCollideWithEntity(Entity $entity): void{
    parent::onCollideWithEntity($entity);

    if($this->getOwningEntity() instanceof Player){
      $ev = new FishingRodHookedEntityEvent($this->getOwningEntity(), $this, $entity);
      $this->server->getPluginManager()->callEvent($ev);
      if(!$ev->isCancelled()){
        $this->setHookedEntity($entity);
      }
    }
  }

  public function setHookedEntity(Entity $entity) : void{
    $this->setDataProperty(self::DATA_RIDER_SEAT_POSITION, self::DATA_TYPE_VECTOR3F, [0, $entity->height * 0.15, 0]); // 0.8 - 0.65

    $pk = new SetEntityLinkPacket();
    $pk->from = $entity->getId();
    $pk->to = $this->getId();
    $pk->type = SetEntityLinkPacket::TYPE_PASSENGER;
    $this->server->broadcastPacket($this->getViewers(), $pk);

    $this->hookedEntity = $entity;
  }

  public function getHookedEntity() : ?Entity{
    return $this->hookedEntity;
  }

  public function releaseHookedEntity() : void{
    if($this->hookedEntity !== null){
      $pk = new SetEntityLinkPacket();
      $pk->from = $this->hookedEntity->getId();
      $pk->to = $this->getId();
      $pk->type = SetEntityLinkPacket::TYPE_REMOVE;
      $this->server->broadcastPacket($this->getViewers(), $pk);
    }
    $this->hookedEntity = null;
  }

  public function onUpdate(int $currentTick): bool{
    parent::onUpdate($currentTick);
		if($this->closed){
			return false;
		}
    return true;
  }

  public function entityBaseTick(int $tickDiff = 1): bool{
    if($this->closed){
      return false;
    }

    parent::entityBaseTick($tickDiff);

    $owner = $this->getOwningEntity();
    if($owner instanceof Player){
      if($owner->closed or !$owner->isAlive() or !$owner->getInventory()->getItemInHand() instanceof FishingRod or $owner->distanceSquared($this) > 1024){ // 32 ** 2
        $this->close();
        return false;
      }

      $this->setForceMovementUpdate(true);

      $waterHeight = 0;
      $block = $this->level->getBlock($this);
      if($block instanceof Water){
        $waterHeight = $block->getDamage() & 0x07 === 0 ? 1 : 1 - $block->getFluidHeightPercent();
      }

      if($this->state === self::STATE_FLYING){
        if($this->hookedEntity !== null){
          $this->motionX = 0;
          $this->motionY = 0;
          $this->motionZ = 0;
          $this->state = self::STATE_HOOKED_ENTITY;
        }elseif($waterHeight > 0){
          $this->state = self::STATE_BOBBING;
        }
      }elseif($this->state === self::STATE_HOOKED_ENTITY){
        if($this->hookedEntity !== null){
          if($this->hookedEntity->closed or !$this->hookedEntity->isAlive()){
            $this->releaseHookedEntity();
            $this->state = self::STATE_FLYING;
          }else{
            $this->x = $this->hookedEntity->x;
            $this->y = $this->hookedEntity->y + $this->hookedEntity->height * 0.8;
            $this->z = $this->hookedEntity->z;
          }
        }
      }elseif($this->state === self::STATE_BOBBING){
        if($waterHeight > 0){
          $this->fishLogic();
        }
      }
    }else{
      $this->close();
      return false;
    }

    return true;
  }

  protected function tryChangeMovement(): void{
		$friction = 1 - $this->drag;

		if($this->applyDragBeforeGravity()){
			$this->motionY *= $friction;
		}

    if(!$this->isInsideOfWater()){
      $this->applyGravity();
    }elseif($this->level->getBlockAt($this->getFloorX(), (int) round($this->getY() + 0.2), $this->getFloorZ()) instanceof Water){
      $this->motionY = 0.4;
    }else{
      $this->motionY = 0;
    }

		if(!$this->applyDragBeforeGravity()){
			$this->motionY *= $friction;
		}

		if($this->onGround){
			$friction *= $this->level->getBlock($this->floor()->subtract(0, 1, 0))->getFrictionFactor();
		}elseif($this->level->getBlock($this->floor()->subtract(0, 1, 0)) instanceof Water){
      $friction *= 0.7;
    }else{
      $friction *= 0.8;
    }

		$this->motionX *= $friction;
		$this->motionZ *= $friction;
	}

  private function fishLogic(): void{
    if($this->ticksCatchable > 0){
      --$this->ticksCatchable;

      if($this->ticksCatchable <= 0){
        $this->ticksCaughtDelay = 0;
        $this->ticksCatchableDelay = 0;
      }else{
        $this->motionY -= 0.2 * lcg_value() * lcg_value();
      }
    }elseif($this->ticksCatchableDelay > 0){
      --$this->ticksCatchableDelay;

      if($this->ticksCatchableDelay > 0){
        $this->fishApproachAngle += Math::randomGaussian() * 4.0;
        $f = $this->fishApproachAngle / 180 * M_PI;
        $f1 = sin($f);
        $f2 = cos($f);
        $d0 = $this->x + ($f1 * $this->ticksCatchableDelay * 0.1);
        $d1 = $this->y + 1;
        $d2 = $this->z + ($f2 * $this->ticksCatchableDelay * 0.1);
        $block = $this->level->getBlock(new Vector3($d0, $d1 - 1, $d2));

        if($block instanceof Water){
          if(lcg_value() < 0.15){
            $this->level->addParticle(new GenericParticle(new Vector3($d0, $d1 - 0.1, $d2), Particle::TYPE_BUBBLE));
          }

          $this->level->addParticle(new GenericParticle(new Vector3($d0, $d1, $d2), Particle::TYPE_WATER_WAKE));
        }
      }else{
        $this->motionY = -0.4 * (0.6 + lcg_value() * 0.4);
        $this->broadcastEntityEvent(EntityEventPacket::FISH_HOOK_HOOK);
        $this->ticksCatchable = mt_rand(20, 40);
      }
    }elseif($this->ticksCaughtDelay > 0){
      --$this->ticksCaughtDelay;
      $f5 = 0.15;

      if($this->ticksCaughtDelay < 20){
        $f5 = ($f5 + (20 - $this->ticksCaughtDelay) * 0.05);
      }elseif($this->ticksCaughtDelay < 40){
        $f5 = ($f5 + (40 - $this->ticksCaughtDelay) * 0.02);
      }elseif($this->ticksCaughtDelay < 60){
        $f5 = ($f5 + (60 - $this->ticksCaughtDelay) * 0.01);
      }

      if(lcg_value() < $f5){
        $f6 = lcg_value() * 2 * M_PI;
        $f7 = 25 + lcg_value() * 35;

        $d4 = $this->x + sin($f6) * $f7 * 0.1;
        $d5 = floor($this->y);
        $d6 = $this->z + cos($f6) * $f7 * 0.1;
        $block = $this->level->getBlock(new Vector3($d4, $d5, $d6));

        if($block instanceof Water){
          $this->level->addParticle(new GenericParticle(new Vector3($d4, $d5 + 1, $d6), Particle::TYPE_SPLASH));
        }
      }

      if($this->ticksCaughtDelay <= 0){
        $this->fishApproachAngle = lcg_value() * 360.0;
        $this->ticksCatchableDelay = mt_rand(20, 80);
      }
    }else{
      $this->ticksCaughtDelay = mt_rand(100, 600);
      $this->ticksCaughtDelay -= 20 * 5; // TODO: Lure
    }
  }

  public function close(): void{
    $owner = $this->getOwningEntity();
    if($owner instanceof Player and $owner->getFishingHook() === $this){
      $owner->setFishingHook(null);
    }

    $this->releaseHookedEntity();
    parent::close();
  }

  public function handleHookRetraction(): int{
    $damage = 0;
    if($this->getOwningEntity() instanceof Player){
      if($this->hookedEntity !== null){
        $ev = new FishingRodCaughtEntityEvent($this->getOwningEntity(), $this, $this->hookedEntity, 0.1);
        $this->server->getPluginManager()->callEvent($ev);

        if(!$ev->isCancelled()){
          $eyePos = $this->getOwningEntity()->add(0, $this->getOwningEntity()->getEyeHeight(), 0);
          $this->hookedEntity->setMotion($eyePos->subtract($this)->multiply($ev->getForce()));
          $damage = 3;
        }
      }elseif($this->ticksCatchable > 0){
        $items = [
          ItemIds::RAW_FISH, ItemIds::RAW_SALMON, ItemIds::CLOWN_FISH
        ];
        $randomFish = $items[mt_rand(0, count($items) - 1)];
        $result = ItemItem::get($randomFish);

        $ev = new FishingRodCaughtFishEvent($this->getOwningEntity(), $this);
        $this->server->getPluginManager()->callEvent($ev);

        if(!$ev->isCancelled()){
          $vector = $this->getOwningEntity()->subtract($this)->multiply(0.1);
          $this->level->dropItem($this, $result, $vector->add(0, $vector->length() * 0.5, 0)->multiply(1.5));
          $damage = 1;
        }
      }
      if($this->isOnGround()){
        $damage = 2;
      }
      $this->close();
    }

    return $damage;
  }

  protected function applyDragBeforeGravity(): bool{
    return false;
  }

  public function spawnTo(Player $player): void{
		$pk = new AddEntityPacket();
		$pk->eid = $this->getId();
		$pk->type = FishingHook::NETWORK_ID;
		$pk->x = $this->x;
		$pk->y = $this->y;
		$pk->z = $this->z;
		$pk->speedX = $this->motionX;
		$pk->speedY = $this->motionY;
		$pk->speedZ = $this->motionZ;
		$pk->yaw = $this->yaw;
		$pk->pitch = $this->pitch;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		parent::spawnTo($player);
	}
}
