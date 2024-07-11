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

use pocketmine\block\{Block, Anvil};
use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\event\entity\EntityBlockChangeEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\level\Position;
use pocketmine\level\sound\AnvilFallSound;
use pocketmine\nbt\tag\ByteTag;
use pocketmine\nbt\tag\IntTag;
use pocketmine\item\Item as ItemItem;
use pocketmine\network\mcpe\protocol\AddEntityPacket;
use pocketmine\Player;

class FallingSand extends Entity {
	const NETWORK_ID = self::FALLING_BLOCK;

	public bool $canCollide = false;
	public bool $keepMovement = true;
	public float $width = 0.98;
	public float $height = 0.98;

	protected float $baseOffset = 0.49;
	protected float $anvilDamage = 0;

	protected float $gravity = 0.04;
	protected float $drag = 0.02;

  protected int $blockId = 0;
  protected int $damage = 0;
  protected Block $block;

  protected function initEntity(){
    parent::initEntity();

		if(isset($this->namedtag->TileID)){
			$this->blockId = $this->namedtag["TileID"];
		}elseif(isset($this->namedtag->Tile)){
			$this->blockId = $this->namedtag["Tile"];
			$this->namedtag->TileID = new IntTag("TileID", $this->blockId);
		}

		if($this->blockId === 0){
			$this->close();
			return;
		}

		if(isset($this->namedtag->Data)){
			$this->damage = $this->namedtag["Data"];
		}

		$this->block = Block::get($this->blockId, $this->damage);
		$this->setDataProperty(self::DATA_VARIANT, self::DATA_TYPE_INT, $this->blockId | ($this->damage << 8));
  }

	public function canCollideWith(Entity $entity) : bool{
		return false;
	}

	public function canBeMovedByCurrents() : bool{
		return false;
	}

	public function attack(EntityDamageEvent $source): bool{
		if($source->getCause() === EntityDamageEvent::CAUSE_VOID){
			return parent::attack($source);
		}
		return false;
	}

	public function onUpdate(int $currentTick): bool{
    if($this->closed){
      return false;
    }

		$pos = Position::fromObject($this->add(-$this->width / 2, $this->height - 0.5, -$this->width / 2)->floor(), $this->getLevel());
    $this->block->position($pos);

		if($this->keepMovement and ($this->y - $this->getLevel()->getHighestBlockAt($this->getFloorX(), $this->getFloorZ()) < 2.5 or $this->getLevel()->getCollidingEntities($this->getBoundingBox()->expandedCopy(0, 0.2, 0), $this) > 0)){
			$this->keepMovement = false;
		}

		$hasUpdate = parent::onUpdate($currentTick);

		$this->anvilDamage = $this->fallDistance > $this->anvilDamage ? $this->fallDistance : $this->anvilDamage;

    if($this->onGround){
      $block = $this->level->getBlock($pos);

      if($block->getId() > 0 and $block->isTransparent() and !$block->canBeReplaced() or abs($this->y - $this->getFloorY()) > 0.001){
			//if(!$block->canBeReplaced() or abs($this->y - $this->getFloorY()) > 0.001){
        //FIXME: anvils are supposed to destroy torches
        $this->getLevel()->dropItem($this, ItemItem::get($this->getBlock(), $this->getDamage()));
      }else{
        $this->server->getPluginManager()->callEvent($ev = new EntityBlockChangeEvent($this, $block, $this->block));
        if(!$ev->isCancelled()){
          $this->getLevel()->setBlock($pos, $ev->getTo(), true);

					if($ev->getTo() instanceof Anvil){
						$this->getLevel()->addSound(new AnvilFallSound($this));
						foreach($this->level->getNearbyEntities($this->boundingBox->grow(0.1, 0.1, 0.1), $this) as $entity){
							if(!$entity->isAlive()){
								continue;
							}
							if($entity instanceof Living){
								$damage = ($this->anvilDamage - 1) * 2;
								if($damage > 40) $damage = 40;
								$ev = new EntityDamageByEntityEvent($this, $entity, EntityDamageByEntityEvent::CAUSE_FALL, $damage, 0.1);
								$entity->attack($ev);
							}
						}
					}
        }
      }
			$this->close();
			return false;
    }

    return $hasUpdate or !$this->onGround;
  }

  public function getBlock(){
    return $this->blockId;
  }

  public function getDamage(){
    return $this->damage;
  }

  public function saveNBT(){
		parent::saveNBT();
		$this->namedtag->TileID = new IntTag("TileID", $this->blockId);
		$this->namedtag->Data = new ByteTag("Data", $this->damage);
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
		$pk->yaw = $this->yaw;
		$pk->pitch = $this->pitch;
		$pk->metadata = $this->dataProperties;
		$player->dataPacket($pk);

		parent::spawnTo($player);
	}
}
